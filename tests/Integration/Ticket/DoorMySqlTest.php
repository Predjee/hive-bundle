<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Ticket;

use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Kernel\MySqlTicketTestKernel;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\FormTickets;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Period;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * Two doors at the same moment.
 */
final class DoorMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUEST = __DIR__ . '/../../Support/Concurrency/door.php';

    private Occasion $occasion;

    private Kind $kind;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->occasion = new Occasion('Night Tide');
        $this->kind = $this->occasion->addKind('Floor');
        $this->kind->giveAccess($this->occasion->addPart('Entrance'), 1, Period::Total);
        $this->kind->sell(2450, 1);
        $this->em->persist($this->occasion);
        $this->em->flush();
    }

    public function testTheLastPlaceIsSoldOnce(): void
    {
        self::assertSame(['gone', 'sold'], $this->together('sell', $this->kind->getId(), ['sold', 'gone']));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_tickets'));
    }

    public function testATicketOpensTheDoorForOneOfThem(): void
    {
        $now = new \DateTimeImmutable();
        $sale = new DoorSale($this->kind, 1, PaidWith::Cash, $now, null);
        $ticket = new PlannedTicket($this->occasion, [$this->kind])->soldAtTheDoor($sale, 1);
        $this->em->persist($sale);
        $this->em->persist($ticket);
        $this->em->flush();

        self::assertSame(['already_in', 'welcome'], $this->together('show', $ticket->getCode(), ['welcome', 'already_in']));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_ticket_entries'));
    }

    public function testTheLastPlaceOfAnotherTimeGoesToOne(): void
    {
        [$from, $to] = $this->slots(null, 1);
        $tickets = [$this->registration($from), $this->registration($from)];
        $this->em->flush();

        self::assertSame(['gone', 'moved'], ParallelProcesses::run(self::REQUEST, array_map(fn (Ticket $ticket): array => ['move', $this->occasion->getId(), $ticket->getId(), $to->getId()], $tickets), ['moved', 'gone']));
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT SUM(quantity) FROM hive_reservations WHERE state = 'confirmed' AND item_reference = ?", ['ticket:' . $to->getId()]));
    }

    /**
     * Each at a time of its own with room enough, by itself. One at the door and one on the site.
     */
    public function testTheLastWhoFitsInIsOneOfTwoTimes(): void
    {
        $this->occasion->getParts()[0]->expectAtChosenTime(true);
        $this->occasion->limitCrowd(1, 180);
        $this->kind->sell(2450, 5);
        [$before, $after] = $this->slots(5, 5);
        $elsewhere = new TimeSlot($this->occasion, new \DateTimeImmutable('+5 days 10:00'), new \DateTimeImmutable('+5 days 11:00'), 5);
        $this->em->persist($elsewhere);
        $moves = $this->registration($elsewhere);
        $this->em->flush();

        $said = ParallelProcesses::run(self::REQUEST, [
            ['sell', $this->occasion->getId(), $this->kind->getId(), $before->getId()],
            ['move', $this->occasion->getId(), $moves->getId(), $after->getId()],
        ], ['sold', 'moved', 'gone']);

        self::assertContains('gone', $said);
        self::assertCount(2, array_unique($said));
    }

    public function testTwoWhoSwapDoNotWaitForEachOther(): void
    {
        [$first, $second] = $this->slots(5, 5);
        $moves = [[$this->registration($first), $second], [$this->registration($second), $first]];
        $this->em->flush();

        self::assertSame(['moved', 'moved'], ParallelProcesses::run(self::REQUEST, array_map(fn (array $move): array => ['move', $this->occasion->getId(), $move[0]->getId(), $move[1]->getId()], $moves), ['moved', 'gone']));
    }

    public function testWhoPaysWhileItIsCalledOffIsNotForgotten(): void
    {
        $form = new Form('swap');
        $form->publish();
        $this->em->persist($form);
        $gives = new FormTickets($form, $this->occasion);
        $gives->give($this->occasion, $this->kind);
        $this->em->persist($gives);
        $sent = array_map(static function () use ($form): Submission {
            $submission = new Submission($form);
            $submission->recordAnswers([
                'step' => [
                    'name' => 'Jan',
                ],
            ], SearchText::none(), AnswerKeys::none());
            $submission->complete();

            return $submission;
        }, range(1, 4));
        array_map($this->em->persist(...), $sent);
        $this->em->flush();

        ParallelProcesses::run(self::REQUEST, [
            ['off', $this->occasion->getId(), '-', '-'],
            ...array_map(fn (Submission $submission): array => ['make', $this->occasion->getId(), $submission->getUuid(), '-'], $sent),
        ], ['make', 'off']);

        self::assertSame([[
            'state' => 'cancelled',
            'tickets' => 4,
        ]], $this->connection->fetchAllAssociative('SELECT state, COUNT(*) AS tickets FROM hive_tickets GROUP BY state'));
        self::assertSame(4, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_ticket_news_receivers'));
    }

    /**
     * @return array{TimeSlot, TimeSlot}
     */
    private function slots(?int $places, ?int $others): array
    {
        $slots = [
            new TimeSlot($this->occasion, new \DateTimeImmutable('+2 days 10:00'), new \DateTimeImmutable('+2 days 11:00'), $places),
            new TimeSlot($this->occasion, new \DateTimeImmutable('+2 days 11:00'), new \DateTimeImmutable('+2 days 12:00'), $others),
        ];
        array_map($this->em->persist(...), $slots);

        return $slots;
    }

    private function registration(TimeSlot $slot): Ticket
    {
        $form = $this->em->find(Form::class, 'swap') ?? new Form('swap');
        $this->em->persist($form);
        $submission = new Submission($form);
        $this->em->persist($submission);
        $ticket = new PlannedTicket($this->occasion, [$this->kind], slots: [$slot])->ofRegistration($submission, 1, new \DateTimeImmutable());
        $this->em->persist($ticket);

        return $ticket;
    }

    /**
     * A park has a hundred thousand of them, and a request has 128 MB.
     */
    public function testADoorReadsManyTicketsAPageAtATime(): void
    {
        $some = 2 * DoorList::PAGE + 10;
        $this->connection->transactional(function () use ($some): void {
            foreach (range(1, $some) as $number) {
                $id = Uuid::v7()->toRfc4122();
                $this->connection->insert('hive_tickets', [
                    'id' => $id,
                    'code' => \sprintf('T%018d', $number),
                    'holder' => 'Person ' . $number,
                    'state' => 'valid',
                    'worth_minor' => 0,
                    'time_changed' => 0,
                    'place' => 1,
                    'made_at' => '2026-01-01',
                    'changed_at' => '2026-01-01',
                    'occasion_id' => $this->occasion->getId(),
                ]);
                $this->connection->insert('hive_ticket_has_kind', [
                    'ticket_id' => $id,
                    'kind_id' => $this->kind->getId(),
                ]);
            }
        });
        $list = self::getContainer()->get('test.list');
        self::assertInstanceOf(DoorList::class, $list);

        $names = [];
        $after = '';
        do {
            memory_reset_peak_usage();
            $before = memory_get_usage();
            $page = $list->of($this->occasion, 'en', $after);
            self::assertLessThan(40_000_000, memory_get_peak_usage() - $before);
            $names = [...$names, ...array_column($page['tickets'], 'name')];
            $after = $page['next'];
        } while ($after !== null);

        self::assertCount($some, array_unique($names));
    }

    /**
     * @param list<string> $expected
     *
     * @return list<string>
     */
    private function together(string $action, string $id, array $expected): array
    {
        $request = [$action, $this->occasion->getId(), $id, $action === 'sell' ? '-' : $this->occasion->getParts()[0]->getId()];

        return ParallelProcesses::run(self::REQUEST, [$request, $request], $expected);
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MySqlTicketTestKernel::class;
    }
}
