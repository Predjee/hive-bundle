<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Ticket\Application\Door\DoorPage;
use Yiggle\Hive\Ticket\Application\Door\DoorRowsInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * @phpstan-import-type DoorEntry from DoorRowsInterface
 *
 * @internal
 */
final readonly class DoctrineDoorRows implements DoorRowsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function page(DoorPage $page, int $most): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('ticket.id')
            ->from(Ticket::class, 'ticket')
            ->leftJoin('ticket.slot', 'slot')
            ->where('ticket.occasion = :occasion')
            ->andWhere('ticket.id > :after')
            ->orderBy('ticket.id')
            ->setMaxResults($most)
            ->setParameter('occasion', $page->occasionId)
            ->setParameter('after', $page->after);
        if ($page->since !== null) {
            $query->andWhere('ticket.changedAt >= :since')->setParameter('since', $page->since);
        } else {
            $query->andWhere('slot.id IS NULL OR (slot.endsAt > :starts AND slot.startsAt < :ends) OR ticket.changedAt >= :starts')
                ->setParameter('starts', $page->dayStarts)
                ->setParameter('ends', $page->dayEnds);
        }

        /** @var list<string> */
        return $query->getQuery()->getSingleColumnResult();
    }

    #[\Override]
    public function of(array $ids, string $day): array
    {
        if ($ids === []) {
            return [];
        }
        /** @var list<array{id: string, code: string, name: string|null, label: string|null, state: TicketState, submission: string|null, reference: string|null, madeAt: \DateTimeImmutable, from: \DateTimeImmutable|null, until: \DateTimeImmutable|null}> $tickets */
        $tickets = $this->em->createQueryBuilder()
            ->select('ticket.id', 'ticket.code', 'ticket.holder AS name', 'ticket.label', 'ticket.state', 'IDENTITY(ticket.submission) AS submission', 'registration.reference', 'ticket.madeAt', 'slot.startsAt AS from', 'slot.endsAt AS until')
            ->from(Ticket::class, 'ticket')
            ->leftJoin('ticket.slot', 'slot')
            ->leftJoin('ticket.submission', 'registration')
            ->where('ticket.id IN (:ids)')
            ->orderBy('ticket.id')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $kinds = $this->kinds($ids);
        $partSlots = $this->partSlots($ids);
        $entries = $this->entries($ids, $day);

        return array_map(static fn (array $ticket): array => [
            ...$ticket,
            'state' => $ticket['state']->value,
            'kinds' => $kinds[$ticket['id']] ?? [],
            'partSlots' => $partSlots[$ticket['id']] ?? [],
            'entries' => $entries[$ticket['id']] ?? [],
        ], $tickets);
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, list<array{part: string, from: \DateTimeImmutable, until: \DateTimeImmutable}>>
     */
    private function partSlots(array $ids): array
    {
        /** @var list<array{ticket: string, part: string, from: \DateTimeImmutable, until: \DateTimeImmutable}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('one.id AS ticket', 'IDENTITY(its.part) AS part', 'its.startsAt AS from', 'its.endsAt AS until')
            ->from(Ticket::class, 'one')
            ->join('one.partSlots', 'its')
            ->where('one.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $slots = [];
        foreach ($rows as ['ticket' => $ticket, 'part' => $part, 'from' => $from, 'until' => $until]) {
            $slots[$ticket][] = [
                'part' => $part,
                'from' => $from,
                'until' => $until,
            ];
        }

        return $slots;
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, list<string>>
     */
    private function kinds(array $ids): array
    {
        /** @var list<array{ticket: string, kind: string}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('one.id AS ticket', 'its.id AS kind')
            ->from(Ticket::class, 'one')
            ->join('one.kinds', 'its')
            ->where('one.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $kinds = [];
        foreach ($rows as $row) {
            $kinds[$row['ticket']][] = $row['kind'];
        }

        return $kinds;
    }

    /**
     * Those of today, those that used up a time the ticket is good for once, and all of them where the days add up.
     *
     * @param list<string> $ids
     *
     * @return array<string, list<DoorEntry>>
     */
    private function entries(array $ids, string $day): array
    {
        /** @var list<array{ticket: string, id: string, part: string, turn: string, day: string, at: \DateTimeImmutable, left: \DateTimeImmutable|null, movedBy: string|null}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('IDENTITY(entry.ticket) AS ticket', 'entry.id', 'IDENTITY(entry.part) AS part', 'entry.turn', 'entry.day', 'entry.at', 'entry.leftAt AS left', 'entry.movedBy')
            ->from(TicketEntry::class, 'entry')
            ->join('entry.part', 'checked')
            ->where('entry.ticket IN (:ids)')
            ->andWhere("entry.day = :day OR entry.turn LIKE '#%' OR checked.goal IS NOT NULL")
            ->orderBy('entry.at')
            ->addOrderBy('entry.id')
            ->setParameter('ids', $ids)
            ->setParameter('day', $day)
            ->getQuery()
            ->getResult();
        $entries = [];
        foreach ($rows as ['ticket' => $ticket, 'id' => $id, 'part' => $part, 'turn' => $turn, 'day' => $on, 'at' => $at, 'left' => $left, 'movedBy' => $movedBy]) {
            $entries[$ticket][] = [
                'id' => $id,
                'part' => $part,
                'turn' => $turn,
                'day' => $on,
                'at' => $at,
                'left' => $left,
                'movedBy' => $movedBy,
            ];
        }

        return $entries;
    }
}
