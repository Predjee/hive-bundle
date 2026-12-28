<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\Console\Tester\CommandTester;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Infrastructure\Console\LinkContactsCommand;
use Yiggle\Hive\Crm\Infrastructure\Sulu\Settings\ContactsSection;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;
use Yiggle\Hive\Tests\Support\Shared\FixedEditors;

/**
 * Who sent what, from the first order on.
 */
final class ContactsFunctionalTest extends CrmFunctionalTestCase
{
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

    public function testACorrectedAddressMovesTheOrderToItsOwner(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $uuid = $this->em->getRepository(Submission::class)->findOneBy([])?->getUuid();
        $correct = function (string $email) use ($uuid): void {
            $url = '/admin/api/hive/submissions/' . $uuid . '/answers';
            $this->client->jsonRequest('POST', $url, [
                'answers' => [
                    $this->json($url)['email'] => $email,
                ],
            ]);
            self::assertResponseIsSuccessful();
            $this->em->clear();
        };
        $linked = fn (): ?string => $this->em->getRepository(ContactLink::class)->findOneBy([])?->getContactId();

        $correct('jan.bakker@example.test');
        self::assertSame('jan.bakker@example.test', $this->people()->people[(string) $linked()]->email);

        // An editor chose somebody else since.
        $this->people()->people['boss'] = new NewPerson('boss@example.test', 'Anna', 'Smit');
        $this->em->getRepository(ContactLink::class)->findOneBy([])?->moveTo('boss', new \DateTimeImmutable());
        $this->em->flush();
        $correct('j.bakker@example.test');
        self::assertSame('boss', $linked());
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
        self::assertSame('No contact is linked to this.', $this->contactNotice($uuid)['text']);
    }

    public function testTwoContactsOfOnePersonAreMergedAndTakenApartAgain(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $this->client->getCookieJar()->clear();
        $this->place([
            'email' => 'jan@work.example.test',
        ]);
        $this->pay('Paid');
        self::assertSame([1, 1], [$this->total('c1'), $this->total('c2')]);

        $this->client->jsonRequest('POST', '/admin/api/hive/contacts/c2/merge', [
            'into' => 'c1',
        ]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(2, $this->total('c1'));
        $merged = $this->json('/admin/api/hive/contacts/c2/activity');
        self::assertSame('Jan Bakker', $merged['mergedInto']['name']);
        self::assertSame(['jan@work.example.test'], array_column($this->json('/admin/api/hive/contacts/c1/activity')['merged'], 'email'));
        $notice = $this->contactNotice($merged['_embedded']['hive_contact_activity'][0]['id']);
        self::assertSame(['Jan Bakker was here once before.', '#/contacts/c1/activity'], [$notice['text'], $notice['link']['url']]);

        $this->client->jsonRequest('POST', '/admin/api/hive/contacts/c1/merge', [
            'into' => 'c2',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('the same contact already', (string) $this->client->getResponse()->getContent());

        $this->client->jsonRequest('DELETE', '/admin/api/hive/contacts/c2/merge');
        self::assertResponseStatusCodeSame(204);
        self::assertSame([1, 1], [$this->total('c1'), $this->total('c2')]);
    }

    public function testEditorsWriteDownWhatToComeBackTo(): void
    {
        $this->people()->people = [
            'c1' => new NewPerson('jan@example.test', 'Jan', 'Bakker'),
        ];
        $this->client->jsonRequest('POST', '/admin/api/hive/contacts/c1/notes', [
            'text' => ' ',
        ]);
        self::assertResponseStatusCodeSame(400);
        $this->expectLoggedErrors('/A note needs a text/');
        foreach ([['Likes red.', ''], ["Call about\nthe offer", '2020-01-31']] as [$text, $day]) {
            $this->client->jsonRequest('POST', '/admin/api/hive/contacts/c1/notes', [
                'text' => $text,
                'dueOn' => $day,
            ]);
            self::assertResponseStatusCodeSame(204);
        }
        $notes = array_column($this->json('/admin/api/hive/contacts/c1/notes')['notes'], null, 'text');
        self::assertNull($notes['Likes red.']['when']);
        $call = $notes["Call about\nthe offer"];
        self::assertSame('late', $call['when']);
        $todo = $this->json('/admin/api/hive/contact-follow-ups')['_embedded']['hive_contact_follow_ups'];
        self::assertSame([['Call about the offer', 'Jan Bakker', 'c1']], array_map(static fn (array $row): array => [$row['label'], $row['person'], $row['opens']], $todo));

        self::assertSame([[FixedEditors::COLLEAGUE, false], [FixedEditors::EDITOR, true]], array_map(static fn (array $editor): array => [$editor['id'], $editor['me']], $this->json('/admin/api/hive/contacts/c1/notes')['editors']));
        foreach ([
            FixedEditors::COLLEAGUE => 'Carl Colleague',
            99 => null,
        ] as $who => $name) {
            $this->client->jsonRequest('PUT', '/admin/api/hive/contact-notes/' . $call['id'], [
                'text' => $call['text'],
                'dueOn' => $call['dueOn'],
                'assignedTo' => $who,
            ]);
            self::assertSame($name, $this->json('/admin/api/hive/contact-follow-ups')['_embedded']['hive_contact_follow_ups'][0]['assignee']);
        }

        $this->client->jsonRequest('PUT', '/admin/api/hive/contact-notes/' . $call['id'], [
            'text' => $call['text'],
            'dueOn' => $call['dueOn'],
            'done' => true,
        ]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->json('/admin/api/hive/contact-follow-ups')['_embedded']['hive_contact_follow_ups']);
        $this->client->request('GET', '/admin/api/hive/contacts/c1/personal-data');
        self::assertStringContainsString('Likes red.', (string) $this->client->getResponse()->getContent(), 'What is written about somebody is theirs to see.');
        $this->client->jsonRequest('DELETE', '/admin/api/hive/contact-notes/' . $call['id']);
        self::assertCount(1, $this->json('/admin/api/hive/contacts/c1/notes')['notes']);
    }

    public function testAnEditorChoosesWhoseSubmissionItIs(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $this->people()->people['c9'] = new NewPerson('mia@example.test', 'Mia', 'Smit');
        $uuid = $this->onlyOrder()->getSubmission()->getUuid();

        self::assertSame([], $this->json('/admin/api/hive/people?search=m')['people']);
        self::assertSame(['c9'], array_column($this->json('/admin/api/hive/people?search=mia')['people'], 'id'));
        $action = $this->contactNotice($uuid)['actions'][0];
        self::assertSame(['Another contact…', 'choose_contact'], [$action['label'], $action['dialog']]);
        $this->client->jsonRequest('POST', $action['endpoint'], [
            'contactId' => 'c9',
        ]);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Linked to Mia Smit.', (string) $this->client->getResponse()->getContent());
        self::assertSame([0, 1], [$this->total('c1'), $this->total('c9')]);

        $this->client->jsonRequest('POST', $action['endpoint'], [
            'contactId' => 'nobody',
        ]);
        self::assertResponseStatusCodeSame(404);
        $this->expectLoggedErrors('/NotFoundHttpException/');
    }

    public function testWhoMayNotSeeContactsGetsNoButtonToThem(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $uuid = $this->onlyOrder()->getSubmission()->getUuid();
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);
        $checker->deny(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW);

        $sections = $this->json('/admin/api/hive/submissions/' . $uuid)['sections'];
        self::assertNotContains('choose_contact', array_column(array_merge(...array_column($sections, 'actions')), 'dialog'));
        self::assertStringNotContainsString('#/contacts/', json_encode($sections, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));
    }

    public function testAFormCanLeaveItsSendersOut(): void
    {
        $this->checkout();
        $section = self::getContainer()->get('test.contacts_section');
        self::assertInstanceOf(ContactsSection::class, $section);
        $form = $this->em->find(Form::class, 'checkout');
        self::assertInstanceOf(Form::class, $form);
        self::assertSame([
            'makesContacts' => true,
        ], $section->read($form));
        $section->write($form, [
            'makesContacts' => false,
        ]);
        $this->em->flush();
        self::assertSame([
            'makesContacts' => false,
        ], $section->read($form));

        $this->place();
        $this->pay('Paid');
        self::assertSame([], $this->people()->people);
        self::assertSame('No contact is linked to this.', $this->contactNotice($this->onlyOrder()->getSubmission()->getUuid())['text']);
    }

    private function total(string $contactId): int
    {
        return $this->json('/admin/api/hive/contacts/' . $contactId . '/activity')['total'];
    }

    /**
     * @return array<string, mixed>
     */
    private function contactNotice(string $uuid): array
    {
        return array_values(array_filter($this->json('/admin/api/hive/submissions/' . $uuid)['sections'], static fn (array $section): bool => array_column($section['actions'], 'dialog') === ['choose_contact']))[0];
    }

    private function links(): int
    {
        return $this->em->getRepository(ContactLink::class)->count([]);
    }
}
