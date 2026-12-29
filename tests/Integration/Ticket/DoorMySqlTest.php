<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Ticket;

use Yiggle\Hive\Tests\Kernel\MySqlTicketTestKernel;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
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
        $ticket = Ticket::soldAtTheDoor($sale, 1, new PlannedTicket($this->occasion, [$this->kind]));
        $this->em->persist($sale);
        $this->em->persist($ticket);
        $this->em->flush();

        self::assertSame(['already_in', 'welcome'], $this->together('show', $ticket->getCode(), ['welcome', 'already_in']));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_ticket_entries'));
    }

    /**
     * @param list<string> $expected
     *
     * @return list<string>
     */
    private function together(string $action, string $id, array $expected): array
    {
        $request = [$action, $this->occasion->getId(), $id, $this->occasion->getParts()[0]->getId()];

        return ParallelProcesses::run(self::REQUEST, [$request, $request], $expected);
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MySqlTicketTestKernel::class;
    }
}
