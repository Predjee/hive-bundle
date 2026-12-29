<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\AnswersEraser;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\TicketTestKernel;
use Yiggle\Hive\Tests\Support\Submission\WebsiteFlowWalker;
use Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm;
use Yiggle\Hive\Ticket\Application\MessageHandler\MakeTicketsOfFormHandler;
use Yiggle\Hive\Ticket\Application\OccasionStart;
use Yiggle\Hive\Ticket\Domain\Leaving;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Pattern;
use Yiggle\Hive\Ticket\Domain\Repository\FormTicketsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;
use Yiggle\Hive\Ticket\Infrastructure\Sulu\Inbox\TicketDetailContributor;
use Yiggle\Hive\Ticket\Infrastructure\Sulu\Settings\TicketsSection;

/**
 * From registering to the door.
 */
final class TicketsFunctionalTest extends FunctionalTestCase
{
    use AtTheDoor;
    use KeepsMails;

    private string $door = '';

    private string $entrance = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->keepMails();
    }

    public function testEverybodyInARegistrationGetsATicketInTheMailAndOnAPage(): void
    {
        $this->walk(Pattern::Daily);
        $this->register(['Jan', 'Mia'], ['5km', '10km']);

        self::assertSame([['Jan de Vries', '5 km'], ['Mia de Vries', '10 km']], array_map(static fn (Ticket $ticket): array => [$ticket->getHolder(), $ticket->getLabel()], $this->tickets()));
        $this->client->followRedirect();
        self::assertSelectorTextSame('.hive-success-card a.hive-btn-primary', 'Open your 2 tickets', 'Without waiting for the mail.');
        $mail = $this->mails[0] ?? null;
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame(['image/png', 'image/png'], array_map(static fn (DataPart $file): string => $file->getContentType(), $mail->getAttachments()));
        self::assertStringContainsString('Open your 2 tickets', (string) $mail->getTextBody());

        self::assertSame(1, preg_match('#http://localhost(/_hive/en/tickets/\S+)#', (string) $mail->getTextBody(), $link));
        $this->client->request('GET', $link[1]);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '.hive-ticket__picture svg');
        self::assertSelectorTextContains('.hive-ticket', 'Jan de Vries');
        self::assertResponseHeaderSame('Referrer-Policy', 'no-referrer');

        $this->expectLoggedErrors('/No route|Not Found|NotFound/');
        $this->client->request('GET', '/_hive/en/tickets/' . $this->tickets()[0]->getSubmission()?->getUuid());
        self::assertResponseStatusCodeSame(404, 'Only with the link from the mail.');
    }

    public function testADoorLetsSomebodyInOnceADay(): void
    {
        $this->walk(Pattern::Daily, 4);
        $this->register(['Jan'], ['5km']);
        [$jan] = $this->tickets();

        $list = $this->json('GET', $this->door . '/list');
        self::assertSame(['Evening Walk', 'Entrance', 4, ['Jan de Vries']], [$list['title'], $list['parts'][0]['name'], $list['parts'][0]['goal'], array_column($list['tickets'], 'name')]);

        self::assertSame('welcome', $this->letIn(strtolower(str_replace('-', '', $jan->getCode())))['admission']);
        $again = $this->letIn($jan->getId());
        self::assertSame('already_in', $again['admission']);
        self::assertCount(1, $again['ticket']['entries']);
        self::assertSame('unknown', $this->letIn('AAAA-AAAA-AAAA-AAAA')['admission']);

        self::assertSame([[
            'made' => 1,
            'in' => 1,
        ]], array_map(static fn (array $form): array => array_intersect_key($form, [
            'made' => 1,
            'in' => 1,
        ]), $this->json('GET', '/admin/api/hive/tickets')['events']));

        $this->json('DELETE', $this->door . '/' . $jan->getId() . '/entry/' . $this->entrance);
        self::assertSame('welcome', $this->letIn($jan->getCode())['admission']);
    }

    public function testAPhoneThatHadNoConnectionSaysLaterWhoCame(): void
    {
        $this->walk(Pattern::Once);
        $this->register(['Jan'], ['5km']);
        [$jan] = $this->tickets();
        $came = new \DateTimeImmutable('-3 hours');

        $answer = $this->letIn($jan->getId(), $came->format(\DATE_ATOM));
        self::assertSame('welcome', $answer['admission']);
        self::assertSame($came->getTimestamp(), new \DateTimeImmutable($answer['ticket']['entries'][0]['at'])->getTimestamp());
        self::assertSame('already_in', $this->letIn($jan->getCode(), $came->modify('+1 minute')->format(\DATE_ATOM))['admission'], 'Another phone without a connection.');
    }

    public function testADoorHearsWhatChanged(): void
    {
        $this->walk(Pattern::Once);
        $this->register(['Jan'], ['5km']);
        $this->register(['Mia'], ['5km']);
        $this->em->getConnection()->executeStatement("UPDATE hive_tickets SET changed_at = '2020-01-01 00:00:00'");
        $this->em->clear();
        $since = urlencode(new \DateTimeImmutable('-1 minute')->format(\DATE_ATOM));
        self::assertSame([], $this->json('GET', $this->door . '/list?since=' . $since)['tickets']);

        $this->json('PUT', $this->door . '/' . $this->tickets()[1]->getId() . '/block');

        self::assertSame([['Mia de Vries', 'blocked']], array_map(static fn (array $ticket): array => [$ticket['name'], $ticket['state']], $this->json('GET', $this->door . '/list?since=' . $since)['tickets']));
        self::assertSame('blocked', $this->letIn($this->tickets()[1]->getCode())['admission']);
        $this->json('DELETE', $this->door . '/' . $this->tickets()[1]->getId() . '/block');
        self::assertSame('welcome', $this->letIn($this->tickets()[1]->getCode())['admission']);
    }

    public function testADoorKnowsWhoIsInside(): void
    {
        $occasion = $this->walk(Pattern::Daily, 1);
        $occasion?->getParts()[0]->watchWhoLeaves(Leaving::Finish);
        $this->em->flush();
        $this->register(['Jan'], ['5km']);
        $code = $this->tickets()[0]->getCode();

        self::assertSame('not_in', $this->letIn($code, out: true)['admission']);
        self::assertNull($this->letIn($code)['ticket']['entries'][0]['left']);
        $finished = $this->letIn($code, out: true);
        self::assertSame('goodbye', $finished['admission']);
        self::assertNotNull($finished['ticket']['entries'][0]['left']);
        self::assertSame('already_in', $this->letIn($code)['admission']);
        self::assertSame('finish', $this->json('GET', $this->door . '/list')['parts'][0]['leaving']);
    }

    public function testADoorKeepsWhatMattersToday(): void
    {
        $occasion = $this->walk(Pattern::Daily) ?? self::fail();
        $this->register(['Jan', 'Mia', 'Lea'], ['5km', '5km', '5km']);
        $this->letIn($this->tickets()[0]->getCode());
        $occasion = $this->em->find(Occasion::class, $occasion->getId()) ?? self::fail();
        $slots = array_map(static fn (string $day): TimeSlot => new TimeSlot($occasion, new \DateTimeImmutable($day), new \DateTimeImmutable($day . ' +1 hour'), null), ['-3 days', '+3 days']);
        array_map($this->em->persist(...), $slots);
        $this->em->flush();
        [$jan, $mia, $lea] = $this->tickets();
        $db = $this->em->getConnection();
        $db->executeStatement("UPDATE hive_tickets SET changed_at = '2020-01-01 00:00:00'");
        $db->executeStatement("UPDATE hive_ticket_entries SET day = '2020-01-01', turn = '2020-01-01#1'");
        $db->update('hive_tickets', [
            'slot_id' => $slots[0]->getId(),
        ], [
            'id' => $mia->getId(),
        ]);
        $db->update('hive_tickets', [
            'slot_id' => $slots[1]->getId(),
        ], [
            'id' => $lea->getId(),
        ]);

        $list = $this->json('GET', $this->door . '/list');
        self::assertSame([[$jan->getId(), []]], array_map(static fn (array $ticket): array => [$ticket['id'], $ticket['entries']], $list['tickets']), 'Not who comes another day, nor how often somebody came last year.');
        self::assertNull($list['next']);
        self::assertSame([], $this->json('GET', $this->door . '/list?after=' . $jan->getId())['tickets']);
        self::assertSame('welcome', $this->letIn($lea->getCode())['admission'], 'Who shows up all the same is looked up.');
    }

    public function testATicketFollowsItsRegistration(): void
    {
        $this->walk(Pattern::Once);
        $submission = $this->register(['Jan', 'Mia'], ['5km', '5km']);
        $codes = array_map(static fn (Ticket $ticket): string => $ticket->getCode(), $this->tickets());

        $eraser = self::getContainer()->get(AnswersEraser::class);
        self::assertInstanceOf(AnswersEraser::class, $eraser);
        $eraser->erase($submission);
        $this->em->flush();
        self::assertSame([null, null], array_map(static fn (Ticket $ticket): ?string => $ticket->getHolder(), $this->tickets()));
        self::assertSame($codes, array_map(static fn (Ticket $ticket): string => $ticket->getCode(), $this->tickets()));

        $this->json('POST', '/admin/api/hive/submissions/' . $submission->getUuid() . '/cancel', []);
        self::assertSame([TicketState::Cancelled, TicketState::Cancelled], array_map(static fn (Ticket $ticket): TicketState => $ticket->getState(), $this->tickets()));
        self::assertSame('cancelled', $this->letIn($codes[0])['admission']);
    }

    public function testWhoRegisteredBeforeGetsATicketToo(): void
    {
        $this->walk(null);
        $submission = $this->register(['Jan'], ['5km']);
        self::assertSame([], $this->tickets());

        $section = self::getContainer()->get(TicketsSection::class);
        self::assertInstanceOf(TicketsSection::class, $section);
        $form = $submission->getForm();
        $section->write($form, [
            'givesTickets' => true,
            'ticketQuestion' => 'walkers',
            'ticketRule' => 'daily',
        ]);
        $this->em->flush();
        $stored = $section->read($form);
        self::assertSame([true, 'walkers'], [$stored['givesTickets'], $stored['ticketQuestion']]);
        self::assertNotSame('new', $stored['ticketKind'], 'Saved again, it does not make another event.');
        self::assertSame('yiggle_hive.tickets.form.summary', $section->summary($form)?->key);

        $handler = self::getContainer()->get(MakeTicketsOfFormHandler::class);
        self::assertInstanceOf(MakeTicketsOfFormHandler::class, $handler);
        $handler(new MakeTicketsOfForm('walk'));
        $handler(new MakeTicketsOfForm('walk'));
        self::assertSame(['Jan de Vries'], array_map(static fn (Ticket $ticket): ?string => $ticket->getHolder(), $this->tickets()));
        $contributor = self::getContainer()->get(TicketDetailContributor::class);
        self::assertInstanceOf(TicketDetailContributor::class, $contributor);
        self::assertSame('One ticket, 0 used.', $contributor->sections($submission, 'en')[0]->toArray()['text']);

        $section->write($form, [
            'givesTickets' => true,
            'ticketQuestion' => '',
        ]);
        self::assertSame('walkers', $section->read($form)['ticketQuestion'], 'Nothing chosen changes nothing.');
        $section->write($form, [
            'givesTickets' => false,
        ]);
        $this->em->flush();
        self::assertFalse($section->read($form)['givesTickets']);
        self::assertCount(1, $this->tickets(), 'Switched on again, the codes people have still work.');
    }

    public function testTheListIsDownloadedWithTheDaysTheyCame(): void
    {
        $this->walk(Pattern::Daily, 4);
        $this->register(['Jan'], ['5km']);
        $this->letIn($this->tickets()[0]->getCode());

        $this->client->request('GET', '/admin/api/hive/tickets/' . $this->tickets()[0]->getOccasion()->getId() . '/export');
        self::assertResponseIsSuccessful();
    }

    private function walk(?Pattern $pattern, ?int $goal = null): ?Occasion
    {
        $form = new Form('walk');
        $form->rename('Evening Walk');
        $step = new Step('step');
        $form->formSteps()->add($step);
        foreach ([['last_name', 'text', []], ['email', 'email', []], ['walkers', 'repeatable_group', [
            'rowFields' => [[
                'type' => 'text',
                'name' => 'name',
                'label' => 'Name',
            ], [
                'type' => 'choice_with_price',
                'name' => 'distance',
                'label' => 'Distance',
                'options' => [[
                    'label' => '5 km',
                    'value' => '5km',
                ], [
                    'label' => '10 km',
                    'value' => '10km',
                ]],
            ]],
        ]]] as [$name, $type, $config]) {
            $field = new Field($name);
            $field->rename($name);
            $field->relabel($name);
            $field->changeType($type);
            $field->configure($config);
            $step->addStepField(new StepField($step, $field));
        }
        $form->changeMailSettings($form->getMailSettings()
            ->withFromEmail('walk@example.test')
            ->withCustomerMail($form->getMailSettings()->customerMail()->withToField('email')));
        $this->em->persist($form);
        if ($pattern !== null) {
            $start = self::getContainer()->get(OccasionStart::class);
            $forms = self::getContainer()->get(FormTicketsRepositoryInterface::class);
            self::assertInstanceOf(OccasionStart::class, $start);
            self::assertInstanceOf(FormTicketsRepositoryInterface::class, $forms);
            $occasion = $start->make('Evening Walk', $pattern);
            $occasion->getParts()[0]->completeAfter($goal);
            $tickets = $forms->start($form, $occasion);
            $tickets->giveOnePer('walkers');
            $tickets->give($occasion, $occasion->getKinds()[0]);
            $this->door = $this->atTheDoorOf($occasion->getId());
            $this->entrance = $occasion->getParts()[0]->getId();
        }
        $this->em->flush();

        return $occasion ?? null;
    }

    /**
     * @param list<string> $names
     * @param list<string> $distances
     */
    private function register(array $names, array $distances): Submission
    {
        new WebsiteFlowWalker($this->client)->complete('walk', [
            'step' => [
                'last_name' => 'de Vries',
                'email' => 'jan@example.test',
                'walkers' => array_map(static fn (string $name, string $distance): array => [
                    'name' => $name . ' de Vries',
                    'distance' => $distance,
                ], $names, $distances),
            ],
        ]);
        $submissions = $this->em->getRepository(Submission::class)->findBy([], [
            'createdAt' => 'DESC',
        ]);

        return $submissions[0] ?? self::fail('Nothing was sent.');
    }

    /**
     * @return list<Ticket>
     */
    private function tickets(): array
    {
        /** @var list<Ticket> */
        return $this->em->createQuery('SELECT ticket FROM ' . Ticket::class . ' ticket JOIN ticket.submission submission ORDER BY submission.createdAt, ticket.id')->getResult();
    }

    /**
     * @return array{admission: string, ticket: array<string, mixed>}
     */
    private function letIn(string $shown, ?string $at = null, bool $out = false): array
    {
        /** @var array{admission: string, ticket: array<string, mixed>} */
        return $this->json('POST', $this->door . '/entries', [
            'ticket' => $shown,
            'part' => $this->entrance,
            'at' => $at,
            'out' => $out,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function json(string $method, string $url, array $body = []): array
    {
        $this->asThePhone();
        $this->client->jsonRequest($method, $url, $body);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);

        return $answer;
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TicketTestKernel::class;
    }
}
