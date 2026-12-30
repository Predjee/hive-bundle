<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * @internal
 */
final readonly class DoctrineTicketRepository implements TicketRepositoryInterface
{
    private const int PART = 500;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?Ticket
    {
        return $this->em->find(Ticket::class, $id);
    }

    #[\Override]
    public function ofCode(string $code): ?Ticket
    {
        return $this->em->getRepository(Ticket::class)->findOneBy([
            'code' => $code,
        ]);
    }

    #[\Override]
    public function ofSubmission(string $submissionUuid): array
    {
        return $this->em->getRepository(Ticket::class)->findBy([
            'submission' => $submissionUuid,
        ], [
            'place' => 'ASC',
        ]);
    }

    #[\Override]
    public function ofSale(string $saleId): array
    {
        return $this->em->getRepository(Ticket::class)->findBy([
            'sale' => $saleId,
        ], [
            'place' => 'ASC',
        ]);
    }

    #[\Override]
    public function eachOf(string $occasionId): iterable
    {
        $after = '';
        do {
            /** @var list<Ticket> $tickets */
            $tickets = $this->em->createQueryBuilder()
                ->select('ticket', 'submission')
                ->from(Ticket::class, 'ticket')
                ->leftJoin('ticket.submission', 'submission')
                ->where('ticket.occasion = :occasion')
                ->andWhere('ticket.id > :after')
                ->orderBy('ticket.id')
                ->setMaxResults(self::PART)
                ->setParameter('occasion', $occasionId)
                ->setParameter('after', $after)
                ->getQuery()
                ->getResult();
            $this->em->createQueryBuilder()
                ->select('ticket', 'entry')
                ->from(Ticket::class, 'ticket')
                ->leftJoin('ticket.entries', 'entry')
                ->where('ticket IN (:tickets)')
                ->setParameter('tickets', $tickets)
                ->getQuery()
                ->getResult();
            yield from $tickets;
            $after = array_last($tickets)?->getId() ?? '';
            $this->em->clear();
        } while (\count($tickets) === self::PART);
    }

    #[\Override]
    public function counts(string $day): array
    {
        /** @var list<array{occasion: string, made: int|string}> $made */
        $made = $this->em->createQuery('SELECT IDENTITY(ticket.occasion) AS occasion, COUNT(ticket.id) AS made FROM ' . Ticket::class . ' ticket WHERE ticket.state = :valid GROUP BY ticket.occasion')
            ->setParameter('valid', TicketState::Valid)
            ->getResult();
        /** @var list<array{occasion: string, came: int|string}> $came */
        $came = $this->em->createQuery('SELECT IDENTITY(ticket.occasion) AS occasion, COUNT(DISTINCT ticket.id) AS came FROM ' . TicketEntry::class . ' entry JOIN entry.ticket ticket WHERE entry.day = :day GROUP BY ticket.occasion')
            ->setParameter('day', $day)
            ->getResult();
        $in = array_column($came, 'came', 'occasion');
        $counts = [];
        foreach ($made as $row) {
            $counts[$row['occasion']] = [
                'made' => (int) $row['made'],
                'in' => (int) ($in[$row['occasion']] ?? 0),
            ];
        }

        return $counts;
    }

    #[\Override]
    public function soldAtTheDoor(Occasion $occasion): array
    {
        $sold = [];
        foreach ([
            'SELECT kind.id AS id, COUNT(ticket.id) AS sold FROM ' . Ticket::class . ' ticket JOIN ticket.kinds kind WHERE ticket.occasion = :occasion AND ticket.sale IS NOT NULL AND ticket.state <> :cancelled GROUP BY kind.id',
            'SELECT IDENTITY(ticket.slot) AS id, COUNT(ticket.id) AS sold FROM ' . Ticket::class . ' ticket WHERE ticket.occasion = :occasion AND ticket.sale IS NOT NULL AND ticket.state <> :cancelled AND ticket.slot IS NOT NULL GROUP BY ticket.slot',
            'SELECT slot.id AS id, COUNT(ticket.id) AS sold FROM ' . Ticket::class . ' ticket JOIN ticket.partSlots slot WHERE ticket.occasion = :occasion AND ticket.sale IS NOT NULL AND ticket.state <> :cancelled GROUP BY slot.id',
        ] as $query) {
            /** @var list<array{id: string, sold: int|string}> $rows */
            $rows = $this->em->createQuery($query)
                ->setParameter('occasion', $occasion)
                ->setParameter('cancelled', TicketState::Cancelled)
                ->getResult();
            $sold += array_map(intval(...), array_column($rows, 'sold', 'id'));
        }

        return $sold;
    }

    #[\Override]
    public function soldAtTheDoorNow(array $slotIds): array
    {
        $sold = [];
        foreach ($slotIds === [] ? [] : [
            'SELECT IDENTITY(ticket.slot) AS id FROM ' . Ticket::class . ' ticket WHERE ticket.slot IN (:slots) AND ticket.sale IS NOT NULL AND ticket.state <> :cancelled',
            'SELECT slot.id AS id FROM ' . Ticket::class . ' ticket JOIN ticket.partSlots slot WHERE slot.id IN (:slots) AND ticket.sale IS NOT NULL AND ticket.state <> :cancelled',
        ] as $query) {
            /** @var list<string> $slots */
            $slots = $this->em->createQuery($query)
                ->setParameter('slots', $slotIds)
                ->setParameter('cancelled', TicketState::Cancelled)
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getSingleColumnResult();
            $sold += array_count_values($slots);
        }

        return $sold;
    }

    #[\Override]
    public function inUse(Occasion $occasion): array
    {
        $ids = [];
        foreach ([
            'SELECT DISTINCT kind.id AS id FROM ' . Ticket::class . ' ticket JOIN ticket.kinds kind WHERE ticket.occasion = :occasion',
            'SELECT DISTINCT IDENTITY(ticket.slot) AS id FROM ' . Ticket::class . ' ticket WHERE ticket.occasion = :occasion AND ticket.slot IS NOT NULL',
            'SELECT DISTINCT slot.id AS id FROM ' . Ticket::class . ' ticket JOIN ticket.partSlots slot WHERE ticket.occasion = :occasion',
            'SELECT DISTINCT IDENTITY(slot.part) AS id FROM ' . Ticket::class . ' ticket JOIN ticket.partSlots slot WHERE ticket.occasion = :occasion',
            'SELECT DISTINCT IDENTITY(entry.part) AS id FROM ' . TicketEntry::class . ' entry JOIN entry.ticket ticket WHERE ticket.occasion = :occasion',
        ] as $query) {
            /** @var list<string> $found */
            $found = $this->em->createQuery($query)->setParameter('occasion', $occasion)->getSingleColumnResult();
            $ids += array_fill_keys($found, true);
        }

        return $ids;
    }

    #[\Override]
    public function changedAt(TimeSlot $slot, \DateTimeImmutable $now): void
    {
        $this->em->createQuery('UPDATE ' . Ticket::class . ' ticket SET ticket.changedAt = :now WHERE ticket.slot = :slot OR :slot MEMBER OF ticket.partSlots')
            ->setParameter('now', $now, Types::DATETIME_IMMUTABLE)
            ->setParameter('slot', $slot)
            ->execute();
    }

    #[\Override]
    public function add(Ticket $ticket): void
    {
        $this->em->persist($ticket);
    }

    #[\Override]
    public function flush(): void
    {
        $this->em->flush();
    }

    #[\Override]
    public function change(Ticket $ticket, \Closure $change): mixed
    {
        return RowLock::change($this->em, $ticket, $change);
    }
}
