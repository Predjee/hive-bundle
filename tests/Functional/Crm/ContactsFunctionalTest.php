<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Symfony\Component\Console\Tester\CommandTester;
use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Infrastructure\Console\LinkContactsCommand;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\Shop\OrdersThroughTheCheckout;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\CrmTestKernel;
use Yiggle\Hive\Tests\Support\Crm\InMemoryPeople;

/**
 * Who sent what, from the first order on.
 */
final class ContactsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return CrmTestKernel::class;
    }

    public function testSomebodyWhoCompletesAnOrderBecomesAContactOnce(): void
    {
        $this->checkout();
        $this->place();
        self::assertSame([], $this->people()->people, 'Who has not paid yet may never come back.');
        $this->pay('Paid');
        self::assertCount(1, $this->people()->people);
        self::assertSame(['jan@example.test', 'Jan', 'Bakker'], array_values((array) $this->people()->people['c1']));

        $this->client->getCookieJar()->clear();
        $this->place([
            'email' => 'JAN@example.test',
            'first_name' => 'J.',
        ]);
        $this->pay('Paid');
        self::assertCount(1, $this->people()->people, 'The same address in capitals is the same person.');
        self::assertSame('Jan', $this->people()->people['c1']->firstName, 'A contact keeps the name it has.');

        $activity = $this->json('/admin/api/hive/contacts/c1/activity');
        self::assertSame(2, $activity['total']);
        self::assertSame([['all', 2], ['orders', 2]], array_map(static fn (array $count): array => [$count['key'], $count['count']], $activity['counts']));
        $rows = $activity['_embedded']['hive_contact_activity'];
        self::assertSame(['Checkout', '€20.00', 'paid'], [$rows[0]['title'], $rows[0]['amount'], $rows[0]['orderState']]);

        $notice = array_values(array_filter($this->json('/admin/api/hive/submissions/' . $rows[0]['id'])['sections'], static fn (array $section): bool => isset($section['link'])))[0];
        self::assertSame(['Jan Bakker was here once before.', '#/contacts/c1/activity'], [$notice['text'], $notice['link']['url']]);
        self::assertSame(0, $this->json('/admin/api/hive/contacts/c2/activity')['total']);
    }

    public function testASubmissionThatIsMadeAnonymousNoLongerNamesItsContact(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        self::assertSame(1, $this->links());

        $submission = $this->em->getRepository(Submission::class)->findOneBy([]);
        self::assertInstanceOf(Submission::class, $submission);
        $submission->anonymize();
        $this->em->flush();
        self::assertSame(0, $this->links());
    }

    public function testWhatWasSentBeforeIsLinkedAfterwardsAndAContactThatIsGoneIsNotNamed(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $this->em->createQuery('DELETE FROM ' . ContactLink::class . ' link')->execute();
        $this->people()->people = [
            'known' => new NewPerson('jan@example.test', 'Johannes', 'Bakker'),
        ];

        $command = self::getContainer()->get('test.link_contacts');
        self::assertInstanceOf(LinkContactsCommand::class, $command);
        $tester = new CommandTester($command);
        $tester->execute([]);
        self::assertStringContainsString('1 submission(s) linked', $tester->getDisplay());
        self::assertSame(1, $this->json('/admin/api/hive/contacts/known/activity')['total']);
        $tester->execute([]);
        self::assertStringContainsString('0 submission(s) linked', $tester->getDisplay());

        $uuid = $this->onlyOrder()->getSubmission()->getUuid();
        $this->people()->down = true;
        $this->json('/admin/api/hive/submissions/' . $uuid);
        $this->people()->down = false;
        $this->people()->people = [];
        self::assertStringNotContainsString('contact', json_encode($this->json('/admin/api/hive/submissions/' . $uuid)['sections'], \JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, string> $customer
     */
    private function place(array $customer = []): void
    {
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer($customer);
        $this->order();
    }

    private function links(): int
    {
        return $this->em->getRepository(ContactLink::class)->count([]);
    }

    private function people(): InMemoryPeople
    {
        $people = self::getContainer()->get(InMemoryPeople::class);
        self::assertInstanceOf(InMemoryPeople::class, $people);

        return $people;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $url): array
    {
        $this->client->jsonRequest('GET', $url);
        self::assertResponseIsSuccessful();

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
