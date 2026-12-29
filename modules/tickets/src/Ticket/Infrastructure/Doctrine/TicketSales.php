<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Repository\TicketSalesInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * @internal
 */
final readonly class TicketSales implements TicketSalesInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function byHour(Occasion $occasion): array
    {
        $rows = [];
        foreach ([false, true] as $atTheDoor) {
            /** @var list<array{hour: string, tickets: int|string, worth: int|string}> $found */
            $found = $this->em->createQuery('SELECT SUBSTRING(ticket.madeAt, 1, 13) AS hour, COUNT(ticket.id) AS tickets, SUM(ticket.worthMinor) AS worth FROM ' . Ticket::class . ' ticket WHERE ticket.occasion = :occasion AND ticket.state <> :cancelled AND ' . ($atTheDoor ? 'ticket.sale IS NOT NULL' : 'ticket.sale IS NULL') . ' GROUP BY hour')
                ->setParameter('occasion', $occasion)
                ->setParameter('cancelled', TicketState::Cancelled)
                ->getResult();
            foreach ($found as $row) {
                $rows[] = [
                    // Stored by the clock of the server, which is what this reads it with.
                    'at' => \DateTimeImmutable::createFromFormat('!Y-m-d H', $row['hour']) ?: throw new \UnexpectedValueException(\sprintf('"%s" is no hour.', $row['hour'])),
                    'atTheDoor' => $atTheDoor,
                    'tickets' => (int) $row['tickets'],
                    'worthMinor' => (int) $row['worth'],
                ];
            }
        }

        return $rows;
    }

    #[\Override]
    public function byKind(Occasion $occasion): array
    {
        $counts = [];
        foreach ([
            'tickets' => 'SELECT kind.id AS id, COUNT(ticket.id) AS total FROM ' . Ticket::class . ' ticket JOIN ticket.kinds kind WHERE ticket.occasion = :occasion AND ticket.state <> :cancelled GROUP BY kind.id',
            'came' => 'SELECT kind.id AS id, COUNT(DISTINCT ticket.id) AS total FROM ' . TicketEntry::class . ' entry JOIN entry.ticket ticket JOIN ticket.kinds kind WHERE ticket.occasion = :occasion AND ticket.state <> :cancelled GROUP BY kind.id',
        ] as $what => $query) {
            /** @var list<array{id: string, total: int|string}> $rows */
            $rows = $this->em->createQuery($query)
                ->setParameter('occasion', $occasion)
                ->setParameter('cancelled', TicketState::Cancelled)
                ->getResult();
            $counts[$what] = array_map(intval(...), array_column($rows, 'total', 'id'));
        }

        $sold = [];
        foreach ($counts['tickets'] as $id => $tickets) {
            $sold[$id] = [
                'tickets' => $tickets,
                'came' => $counts['came'][$id] ?? 0,
            ];
        }

        return $sold;
    }
}
