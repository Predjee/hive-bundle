<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Account;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Error\RuntimeError;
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
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;
use Yiggle\Hive\Shop\Domain\Model\SaleValue;
use Yiggle\Hive\Shop\Domain\Model\Wish;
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

    public function testAnOrderHasAPageWhereItIsOrderedAgain(): void
    {
        $this->janOrders();
        $reference = $this->onlyOrder()->getSubmission()->getReference();
        $this->client->request('GET', self::PAGE . '/orders/' . $reference);
        self::assertSelectorExists('input[type=email]', 'Who is not logged in sees nothing of it.');
        self::assertInputValueSame('back', self::PAGE . '/orders/' . $reference);

        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        $this->client->followRedirect();
        self::assertSelectorTextSame('nav.hive-account__menu [aria-current]', 'Overview');
        $this->client->request('GET', self::PAGE . '/orders');
        self::assertSelectorTextSame('h1', 'Orders');
        self::assertSelectorTextContains('.hive-account__row-title a', 'Classic', 'The product, not its number.');
        $this->client->click($this->client->getCrawler()->filter('.hive-account__row-title a')->link());
        self::assertSelectorTextContains('h1', $reference);
        self::assertSelectorTextContains('address', 'Damrak 1');

        $this->client->submitForm('Order again');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-shop-notice', 'Your earlier order is in your cart');
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');

        $gone = ['/orders/not-mine', '/details/anything', '/nothing'];
        $this->expectLoggedErrors(...array_fill(0, \count($gone), '/Not Found/'));
        foreach ($gone as $page) {
            $this->client->request('GET', self::PAGE . $page);
            self::assertResponseStatusCodeSame(404);
        }
    }

    public function testSomebodyChangesTheirAddressAndTheCheckoutKnowsIt(): void
    {
        $this->janOrders();
        $this->client->request('POST', self::PAGE . '/details', [
            'lastName' => 'Stranger',
        ]);
        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        $this->client->request('GET', self::PAGE . '/details');
        self::assertInputValueSame('street', 'Damrak 1', 'As they gave it with their order.');
        self::assertInputValueSame('lastName', 'Bakker');

        $this->client->submitForm('Save', [
            'lastName' => ' ',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[role=alert]', 'Fill in your last name');
        $this->client->submitForm('Save', [
            'street' => 'Rokin 2',
            'city' => 'Utrecht',
            'country' => 'NL',
            'phone' => '030 1234567',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('[role=status]', 'saved');
        self::assertInputValueSame('phone', '030 1234567');

        $this->client->request('GET', self::PAGE . '/my-data');
        self::assertStringContainsString('030 1234567', (string) $this->client->getResponse()->getContent());
        $this->fillCart(1);
        $this->toCheckout();
        self::assertStringContainsString('Rokin 2', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('030 1234567', (string) $this->client->getResponse()->getContent());
    }

    /**
     * The account as parts of an ordinary, cached page of the site.
     */
    public function testAPageOfTheSiteIsTheAccount(): void
    {
        $this->janOrders();
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        self::assertStringContainsString('src="/_hive/en/account/part/orders"', $twig->createTemplate("{{ hive_account_part('orders') }}")->render());
        $part = self::PAGE . '/part/';

        $this->client->request('GET', $part . 'orders?back=/en/mine');
        self::assertSame('', trim($this->client->getCrawler()->filter('turbo-frame#hive-account-orders')->text()));
        $this->client->request('GET', $part . 'login?back=/en/mine');
        $this->client->submitForm('Mail me a link', [
            'email' => 'jan@example.test',
        ]);
        $mail = self::getMailerMessage();
        self::assertNotNull($mail);
        $this->client->followRedirect();
        self::assertSelectorTextContains('turbo-frame#hive-account-login [role=status]', 'If we know this address');

        self::assertSame(1, preg_match('#/_hive/en/account/open/[0-9a-f]{64}\?back=[\w/%]+#', (string) quoted_printable_decode($mail->toString()), $link));
        $this->client->request('GET', $link[0]);
        $this->client->submitForm('Log in');
        self::assertResponseRedirects('/en/mine');
        $this->client->request('GET', $part . 'orders');
        self::assertSelectorTextContains('turbo-frame', '€20.00');
        $this->client->request('GET', $part . 'login?back=/en/mine');
        $this->client->submitForm('Log out');
        self::assertResponseRedirects('/en/mine');

        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('It has: login, orders, wishes, sent, details');
        $twig->createTemplate("{{ hive_account_part('ordres') }}")->render();
    }

    public function testAWishListFollowsWhoLogsIn(): void
    {
        $this->janOrders();
        $product = (string) $this->em->getConnection()->fetchOne('SELECT id FROM hive_catalog_products');
        $this->client->request('POST', '/_hive/en/wish-list/add', [
            'product' => $product,
        ]);
        $kept = $this->em->getRepository(Wish::class)->findAll();
        self::assertCount(1, $kept);
        self::assertStringStartsWith('browser:', $kept[0]->getOwner());

        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        $this->client->followRedirect();
        self::assertSelectorExists('.hive-wishes', 'Without going by the wish list first.');
        $this->em->clear();
        $owner = $this->em->getRepository(Wish::class)->findAll()[0]->getOwner();
        self::assertStringStartsWith('buyer:', $owner);
        $this->client->request('GET', self::PAGE . '/wishes');
        self::assertSelectorTextContains('h1', 'Wish list');
        self::assertSelectorExists('.hive-wishes');

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/_hive/en/wish-list');
        self::assertSelectorNotExists('.hive-wishes');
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

    public function testAGroupSeesAndPaysItsOwnPrices(): void
    {
        $this->janOrders();
        $buyers = new ContactGroup('Wholesale', [
            'groupBought' => 'products',
            'groupProducts' => [$this->shirt->getId()],
        ]);
        $agreement = new PriceAgreement('Wholesale', 'EUR');
        $agreement->agreeWith($buyers->getId());
        $agreement->charge([new AgreedStep(1, SaleValue::percentOff(25))], 'EUR');
        $this->em->persist($buyers);
        $this->em->persist($agreement);
        $this->em->flush();

        $this->open($this->shirt->getVariants()[0]->getId());
        self::assertSelectorTextContains('.hive-catalog-price__amount', '€20.00', 'The page is the same for everybody.');
        $price = $this->client->getCrawler()->filter('[data-controller="yiggle--hive-bundle--own-price"]');
        $question = $price->attr('data-yiggle--hive-bundle--own-price-url-value') . '?of[]=' . urlencode((string) $price->attr('data-yiggle--hive-bundle--own-price-key-value'));
        $this->client->request('GET', $question);
        self::assertSame('{}', $this->client->getResponse()->getContent());
        $this->client->request('GET', '/_hive/en/own-prices?of=x&of[]=../y');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', $this->link('jan@example.test'));
        $this->client->submitForm('Log in');
        $this->client->request('GET', $question);
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);
        self::assertCount(1, $answer);
        self::assertStringContainsString('€15.00', (string) reset($answer));
        self::assertStringContainsString('<s>€20.00</s>', (string) reset($answer));
        self::assertStringContainsString('Your price', (string) reset($answer));
        self::assertStringNotContainsString('data-controller', (string) reset($answer));

        $this->fillCart(2);
        self::assertSelectorTextContains('.hive-cart__total', '€30.00');
    }

    public function testAnEditorEntersAnOrderAtThePricesOfAGroup(): void
    {
        $this->janOrders();
        $wholesale = new ContactGroup('Wholesale', [
            'groupBought' => 'anything',
        ]);
        $agreement = new PriceAgreement('Wholesale', 'EUR');
        $agreement->agreeWith($wholesale->getId());
        $agreement->charge([new AgreedStep(1, SaleValue::percentOff(25))], 'EUR');
        $this->em->persist($wholesale);
        $this->em->persist($agreement);
        $this->em->flush();
        $this->fillCart(1);
        self::assertSelectorNotExists('.hive-cart__prices-of', 'A visitor chooses no prices.');
        $this->client->request('POST', '/_hive/en/cart/prices-of', [
            'group' => $wholesale->getId(),
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');

        $this->client->request('GET', '/admin/api/hive/forms/checkout/entry-link');
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);
        $this->client->request('GET', $answer['url']);
        $this->client->followRedirect();
        $this->fillCart(2);
        self::assertSelectorTextContains('.hive-cart__total', '€40.00');
        $this->client->submitForm('Apply', [
            'group' => $wholesale->getId(),
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__total', '€30.00');
        self::assertSelectorTextSame('.hive-cart__line-total s', '€40.00');
        self::assertSelectorNotExists('.hive-cart__note', 'Who chose the prices knows that they changed.');
        self::assertSelectorExists('option[value="' . $wholesale->getId() . '"][selected]');
        $this->client->request('POST', '/_hive/en/cart/prices-of', [
            'group' => 'made-up',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__total', '€30.00');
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
