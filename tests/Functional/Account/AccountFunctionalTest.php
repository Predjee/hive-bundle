<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Account;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Account\Application\Customer\CustomerGroups;
use Yiggle\Hive\Account\Domain\Model\AccountKey;
use Yiggle\Hive\Account\Infrastructure\Sulu\Audience\ContactGroupRule;
use Yiggle\Hive\Account\Infrastructure\Sulu\Audience\LoggedInRule;
use Yiggle\Hive\Account\Infrastructure\Sulu\Settings\ShownInAccountSection;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Tests\Functional\Crm\CrmFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\AccountTestKernel;

/**
 * From an email address to what is theirs, and nothing of anybody else.
 */
final class AccountFunctionalTest extends CrmFunctionalTestCase
{
    private const string PAGE = '/_hive/en/account';

    #[\Override]
    protected static function getKernelClass(): string
    {
        return AccountTestKernel::class;
    }

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        // The tries of an earlier test count otherwise.
        $cache = self::getContainer()->get('cache.app');
        self::assertInstanceOf(CacheItemPoolInterface::class, $cache);
        $cache->clear();
    }

    public function testSomebodyLogsInOnceWithALinkAndSeesTheirOrder(): void
    {
        $this->janOrders();
        $link = $this->link('JAN@example.test');

        $this->client->request('GET', $link);
        self::assertResponseHeaderSame('Referrer-Policy', 'no-referrer');
        self::assertSame(1, $this->em->getRepository(AccountKey::class)->count([]), 'A link scanner uses nothing up.');
        $this->client->submitForm('Log in');
        self::assertResponseRedirects(self::PAGE);
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Hello Jan Bakker');
        self::assertSelectorTextContains('main', '€20.00');
        self::assertSelectorTextContains('main', 'Paid');
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        $this->client->request('GET', self::PAGE . '/my-data');
        self::assertStringContainsString('Damrak 1', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', self::PAGE);
        $this->client->submitForm('Log out');
        $this->client->followRedirect();
        self::assertSelectorExists('input[type=email]');
        self::assertSame(0, $this->em->getRepository(AccountKey::class)->count([]));

        $this->client->request('GET', $link);
        self::assertSelectorTextContains('[role=alert]', 'used already or is too old');
        $this->client->request('POST', $link);
        self::assertResponseIsSuccessful();
        self::assertResponseNotHasCookie('hive_account');
        $this->client->request('GET', self::PAGE . '/my-data');
        self::assertResponseRedirects(self::PAGE);
    }

    public function testAnUnknownAddressGetsTheSameAnswerAndNoMail(): void
    {
        $this->janOrders();
        $this->ask('nobody@example.test');
        self::assertResponseRedirects(self::PAGE . '?result=sent');
        self::assertEmailCount(0);
        $this->ask('no address');
        self::assertResponseRedirects(self::PAGE . '?result=invalid');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[role=alert]', 'not an email address');
    }

    public function testNoOtherSiteAndNoListOfAddressesGetsIn(): void
    {
        $this->client->request('POST', self::PAGE . '/ask', [
            'email' => 'jan@example.test',
        ], server: [
            'HTTP_SEC_FETCH_SITE' => 'cross-site',
        ]);
        self::assertResponseStatusCodeSame(403);
        for ($try = 0; $try < 10; ++$try) {
            $this->ask(\sprintf('jan%d@example.test', $try));
            self::assertResponseRedirects(self::PAGE . '?result=sent');
        }
        $this->ask('jan@example.test');
        self::assertResponseRedirects(self::PAGE . '?result=busy');
    }

    public function testALinkNeverGoesToAHostSomebodyMadeUp(): void
    {
        $this->janOrders();
        $this->client->request('POST', self::PAGE . '/ask', [
            'email' => 'jan@example.test',
        ], server: [
            'HTTP_HOST' => 'evil.example.test',
        ]);
        $mail = self::getMailerMessage();
        self::assertNotNull($mail);
        self::assertStringNotContainsString('evil.example.test', $mail->toString());
    }

    public function testAFormIsShownOnlyWhenAnEditorSaysSo(): void
    {
        $section = self::getContainer()->get(ShownInAccountSection::class);
        self::assertInstanceOf(ShownInAccountSection::class, $section);
        $form = new Form('contact');
        $this->em->persist($form);
        $this->em->flush();
        self::assertSame([
            'shownInAccount' => false,
        ], $section->read($form));
        $section->write($form, [
            'shownInAccount' => true,
        ]);
        $this->em->flush();
        self::assertSame([
            'shownInAccount' => true,
        ], $section->read($form));
    }

    public function testSuluShowsContentByWhatSomebodyBought(): void
    {
        $this->janOrders();
        $buyers = new ContactGroup('Buyers', [
            'groupBought' => 'products',
            'groupProducts' => [$this->shirt->getId()],
        ]);
        $others = new ContactGroup('Others', [
            'groupBought' => 'products',
            'groupProducts' => ['another'],
        ]);
        $this->em->persist($buyers);
        $this->em->persist($others);
        $this->em->flush();
        self::assertSame([false, true, false], $this->rules(null, $buyers));

        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        self::assertResponseHeaderSame('Clear-Site-Data', '"cache"');
        $cookie = $this->client->getCookieJar()->get('hive_account')?->getValue();
        self::assertSame([true, false, true], $this->rules($cookie, $buyers));
        self::assertSame([true, false, false], $this->rules($cookie, $others));
    }

    public function testTheCheckoutKnowsWhoIsLoggedInAndNobodyElse(): void
    {
        $this->janOrders();
        $this->fillCart(1);
        $this->toCheckout();
        self::assertStringNotContainsString('Damrak 1', (string) $this->client->getResponse()->getContent());
        $this->client->getCookieJar()->clear();

        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        $this->fillCart(1);
        $this->toCheckout();
        foreach ([
            'first_name' => 'Jan',
            'email' => 'jan@example.test',
            'billing_street' => 'Damrak 1',
        ] as $field => $known) {
            self::assertInputValueSame('hive_flow[customer][' . $field . ']', $known);
        }
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testAFormKnowsTheGroupsOfWhoIsLoggedIn(): void
    {
        $this->janOrders();
        $buyers = new ContactGroup('Buyers', [
            'groupBought' => 'products',
            'groupProducts' => [$this->shirt->getId()],
        ]);
        $this->em->persist($buyers);
        $this->em->flush();
        $form = $this->em->find(Form::class, 'checkout');
        self::assertInstanceOf(Form::class, $form);
        $step = [...$form->getSteps()][0];
        $field = new Field();
        $field->rename('group');
        $field->relabel('Group');
        $field->changeType(CoreFieldType::KNOWN_ANSWER);
        $field->configure([
            'optionSource' => CustomerGroups::KEY . ':' . CustomerGroups::LIST,
        ]);
        $step->addStepField(new StepField($step, $field)->placeAt(90));
        $this->em->persist($field);
        $this->em->flush();

        $this->fillCart(1);
        $this->toCheckout();
        self::assertSelectorExists('template[data-hive-condition-name="group"][data-hive-condition-value="[]"]');
        $this->client->getCookieJar()->clear();

        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        $this->fillCart(1);
        $this->toCheckout();
        self::assertSame('["' . $buyers->getId() . '"]', $this->client->getCrawler()->filter('[data-hive-condition-name="group"]')->attr('data-hive-condition-value'));
    }

    /**
     * As Sulu's cache asks: with the cookies in the header only.
     *
     * @return array{bool, bool, bool} logged in, not logged in, in the group
     */
    private function rules(?string $cookie, ContactGroup $group): array
    {
        $requests = self::getContainer()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requests);
        $requests->push(Request::create('/', server: $cookie === null ? [] : [
            'HTTP_COOKIE' => 'a=b; hive_account=' . $cookie,
        ]));
        $loggedIn = self::getContainer()->get(LoggedInRule::class);
        $inGroup = self::getContainer()->get(ContactGroupRule::class);
        self::assertInstanceOf(LoggedInRule::class, $loggedIn);
        self::assertInstanceOf(ContactGroupRule::class, $inGroup);
        $answers = [$loggedIn->evaluate([
            LoggedInRule::ALIAS => 'yes',
        ]), $loggedIn->evaluate([
            LoggedInRule::ALIAS => 'no',
        ]), $inGroup->evaluate([
            ContactGroupRule::ALIAS => $group->getId(),
        ])];
        $requests->pop();

        return $answers;
    }

    private function janOrders(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $this->client->getCookieJar()->clear();
    }

    private function ask(string $email): void
    {
        $this->client->request('POST', self::PAGE . '/ask', [
            'email' => $email,
        ]);
    }

    private function link(string $email): string
    {
        $this->ask($email);
        self::assertResponseRedirects(self::PAGE . '?result=sent');
        $mail = self::getMailerMessage();
        self::assertNotNull($mail);
        self::assertEmailSubjectContains($mail, 'Log in at');
        self::assertSame(1, preg_match('#/_hive/en/account/open/[0-9a-f]{64}#', (string) quoted_printable_decode($mail->toString()), $found));

        return $found[0];
    }
}
