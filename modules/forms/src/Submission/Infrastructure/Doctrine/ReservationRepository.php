<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;
use Yiggle\Hive\Submission\Domain\Model\ReservationState;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;

/**
 * @internal
 */
final readonly class ReservationRepository implements ReservationRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $submissionUuid, ItemReference $item): ?Reservation
    {
        return $this->em->getRepository(Reservation::class)->findOneBy([
            'submission' => $submissionUuid,
            'itemReference' => $item->value,
        ]);
    }

    #[\Override]
    public function forSubmission(string $submissionUuid, string $itemPrefix = ''): array
    {
        return $this->withPrefix(
            $this->em->createQueryBuilder()
                ->select('r')
                ->from(Reservation::class, 'r')
                ->andWhere('r.submission = :submission')
                ->setParameter('submission', $submissionUuid)
                ->orderBy('r.itemReference', 'ASC'),
            $itemPrefix,
        )->getQuery()->getResult();
    }

    #[\Override]
    public function save(Reservation ...$reservations): void
    {
        foreach ($reservations as $reservation) {
            $this->em->persist($reservation);
        }
        $this->em->flush();
    }

    #[\Override]
    public function waitingByItem(string $itemPrefix, \DateTimeImmutable $now): array
    {
        $rows = $this->withPrefix(
            $this->em->createQueryBuilder()
                ->select('r.itemReference AS item', 'SUM(r.quantity) AS quantity')
                ->from(Reservation::class, 'r')
                ->andWhere('r.state = :held')
                ->andWhere('r.expiresAt > :now')
                ->setParameter('held', ReservationState::Held->value)
                ->setParameter('now', $now)
                ->groupBy('r.itemReference'),
            $itemPrefix,
        )->getQuery()->getArrayResult();

        $waiting = [];
        foreach ($rows as $row) {
            $waiting[(string) $row['item']] = (int) $row['quantity'];
        }

        return $waiting;
    }

    #[\Override]
    public function lock(Reservation $reservation): void
    {
        $this->em->refresh($reservation, LockMode::PESSIMISTIC_WRITE);
    }

    #[\Override]
    public function waitingFor(ItemReference $item, string $exceptSubmissionUuid, \DateTimeImmutable $now): int
    {
        $quantities = $this->em->createQueryBuilder()
            ->select('r.quantity')
            ->from(Reservation::class, 'r')
            ->andWhere('r.itemReference = :item')
            ->andWhere('r.state = :held')
            ->andWhere('r.expiresAt > :now')
            ->andWhere('r.submission <> :submission')
            ->setParameter('item', $item->value)
            ->setParameter('held', ReservationState::Held->value)
            ->setParameter('now', $now)
            ->setParameter('submission', $exceptSubmissionUuid)
            ->getQuery()
            // A locking read, so it sees holds committed after this transaction began.
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getSingleColumnResult();

        return array_sum(array_map(intval(...), $quantities));
    }

    #[\Override]
    public function takenOf(ItemReference $item, string $exceptSubmissionUuid, \DateTimeImmutable $now): int
    {
        $quantities = $this->taken($now)
            ->select('r.quantity')
            ->andWhere('r.itemReference = :item')
            ->andWhere('r.submission <> :submission')
            ->setParameter('item', $item->value)
            ->setParameter('submission', $exceptSubmissionUuid)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getSingleColumnResult();

        return array_sum(array_map(intval(...), $quantities));
    }

    #[\Override]
    public function takenOfAll(array $items, \DateTimeImmutable $now): array
    {
        /** @var list<array{item: string, quantity: int}> $rows */
        $rows = $items === [] ? [] : $this->taken($now)
            ->select('r.itemReference AS item', 'r.quantity AS quantity')
            ->andWhere('r.itemReference IN (:items)')
            ->setParameter('items', array_map(static fn (ItemReference $item): string => $item->value, $items))
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getArrayResult();
        $taken = [];
        foreach ($rows as $row) {
            $taken[$row['item']] = ($taken[$row['item']] ?? 0) + $row['quantity'];
        }

        return $taken;
    }

    #[\Override]
    public function takenByItem(string $itemPrefix, \DateTimeImmutable $now): array
    {
        $rows = $this->withPrefix($this->taken($now)->select('r.itemReference AS item', 'SUM(r.quantity) AS quantity')->groupBy('r.itemReference'), $itemPrefix)
            ->getQuery()
            ->getArrayResult();

        return array_map(intval(...), array_column($rows, 'quantity', 'item'));
    }

    private function taken(\DateTimeImmutable $now): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->from(Reservation::class, 'r')
            ->andWhere('r.state = :confirmed OR (r.state = :held AND r.expiresAt > :now)')
            ->setParameter('confirmed', ReservationState::Confirmed->value)
            ->setParameter('held', ReservationState::Held->value)
            ->setParameter('now', $now);
    }

    #[\Override]
    public function overLimitBySubmission(array $submissionUuids): array
    {
        if ($submissionUuids === []) {
            return [];
        }

        $rows = $this->em->createQueryBuilder()
            ->select('IDENTITY(r.submission) AS submission', 'MAX(r.overLimit) AS overLimit')
            ->from(Reservation::class, 'r')
            ->andWhere('r.submission IN (:submissions)')
            ->andWhere('r.state = :confirmed')
            ->andWhere('r.overLimit > 0')
            ->andWhere('r.awaited = false')
            ->setParameter('submissions', $submissionUuids)
            ->setParameter('confirmed', ReservationState::Confirmed->value)
            ->groupBy('r.submission')
            ->getQuery()
            ->getArrayResult();

        $overLimit = [];
        foreach ($rows as $row) {
            $overLimit[(string) $row['submission']] = (int) $row['overLimit'];
        }

        return $overLimit;
    }

    private function withPrefix(QueryBuilder $qb, string $prefix): QueryBuilder
    {
        if ($prefix === '') {
            return $qb;
        }

        return $qb->andWhere('SUBSTRING(r.itemReference, 1, :prefixLength) = :prefix')
            ->setParameter('prefixLength', mb_strlen($prefix))
            ->setParameter('prefix', $prefix);
    }
}
