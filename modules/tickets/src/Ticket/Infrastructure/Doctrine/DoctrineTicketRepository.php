<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * @internal
 */
final readonly class DoctrineTicketRepository implements TicketRepositoryInterface
{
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
    public function ofOccasion(string $occasionId, ?\DateTimeImmutable $changedSince = null): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('ticket', 'entry', 'slot', 'submission')
            ->from(Ticket::class, 'ticket')
            ->leftJoin('ticket.entries', 'entry')
            ->leftJoin('ticket.slot', 'slot')
            ->leftJoin('ticket.submission', 'submission')
            ->where('ticket.occasion = :occasion')
            ->orderBy('ticket.holder')
            ->addOrderBy('ticket.id')
            ->setParameter('occasion', $occasionId);
        if ($changedSince !== null) {
            $query->andWhere('ticket.changedAt >= :since')->setParameter('since', $changedSince);
        }
        /** @var list<Ticket> $tickets */
        $tickets = $query->getQuery()->getResult();
        $this->readKinds($tickets);

        return $tickets;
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
        foreach (['kind.id', 'IDENTITY(ticket.slot)'] as $what) {
            /** @var list<array{id: string|null, sold: int|string}> $rows */
            $rows = $this->em->createQuery('SELECT ' . $what . ' AS id, COUNT(ticket.id) AS sold FROM ' . Ticket::class . ' ticket JOIN ticket.kinds kind WHERE ticket.occasion = :occasion AND ticket.sale IS NOT NULL AND ticket.state <> :cancelled GROUP BY ' . ($what === 'kind.id' ? $what : 'ticket.slot'))
                ->setParameter('occasion', $occasion)
                ->setParameter('cancelled', TicketState::Cancelled)
                ->getResult();
            $sold += array_map(intval(...), array_column(array_filter($rows, static fn (array $row): bool => $row['id'] !== null), 'sold', 'id'));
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
            'SELECT DISTINCT IDENTITY(entry.part) AS id FROM ' . TicketEntry::class . ' entry JOIN entry.ticket ticket WHERE ticket.occasion = :occasion',
        ] as $query) {
            /** @var list<string> $found */
            $found = $this->em->createQuery($query)->setParameter('occasion', $occasion)->getSingleColumnResult();
            $ids += array_fill_keys($found, true);
        }

        return $ids;
    }

    /**
     * In one query, as a door asks for everybody.
     *
     * @param list<Ticket> $tickets
     */
    private function readKinds(array $tickets): void
    {
        foreach (array_chunk($tickets, 500) as $some) {
            $this->em->createQueryBuilder()
                ->select('ticket', 'kind')
                ->from(Ticket::class, 'ticket')
                ->leftJoin('ticket.kinds', 'kind')
                ->where('ticket IN (:tickets)')
                ->setParameter('tickets', $some)
                ->getQuery()
                ->getResult();
        }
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
