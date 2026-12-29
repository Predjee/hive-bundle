<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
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
    public function ofForm(string $formUuid, ?\DateTimeImmutable $changedSince = null): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('ticket', 'entry')
            ->from(Ticket::class, 'ticket')
            ->leftJoin('ticket.entries', 'entry')
            ->where('ticket.formUuid = :form')
            ->orderBy('ticket.holder')
            ->addOrderBy('ticket.id')
            ->setParameter('form', $formUuid);
        if ($changedSince !== null) {
            $query->andWhere('ticket.changedAt >= :since')->setParameter('since', $changedSince);
        }

        /** @var list<Ticket> */
        return $query->getQuery()->getResult();
    }

    #[\Override]
    public function counts(string $day): array
    {
        /** @var list<array{form: string, made: int|string}> $made */
        $made = $this->em->createQuery('SELECT ticket.formUuid AS form, COUNT(ticket.id) AS made FROM ' . Ticket::class . ' ticket WHERE ticket.state = :valid GROUP BY ticket.formUuid')
            ->setParameter('valid', TicketState::Valid)
            ->getResult();
        /** @var list<array{form: string, came: int|string}> $came */
        $came = $this->em->createQuery('SELECT ticket.formUuid AS form, COUNT(DISTINCT ticket.id) AS came FROM ' . TicketEntry::class . ' entry JOIN entry.ticket ticket WHERE entry.slot = :once OR entry.slot LIKE :day GROUP BY ticket.formUuid')
            ->setParameter('once', 'once')
            ->setParameter('day', $day . '%')
            ->getResult();
        $in = array_column($came, 'came', 'form');
        $counts = [];
        foreach ($made as $row) {
            $counts[$row['form']] = [
                'made' => (int) $row['made'],
                'in' => (int) ($in[$row['form']] ?? 0),
            ];
        }

        return $counts;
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
