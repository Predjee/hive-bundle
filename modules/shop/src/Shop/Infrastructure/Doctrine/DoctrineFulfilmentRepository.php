<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * @extends ServiceEntityRepository<Fulfilment>
 *
 * @internal
 */
final class DoctrineFulfilmentRepository extends ServiceEntityRepository implements FulfilmentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fulfilment::class);
    }

    #[\Override]
    public function ofOrder(string $orderId): ?Fulfilment
    {
        return $this->find($orderId);
    }

    #[\Override]
    public function ofSubmission(string $submissionUuid): ?Fulfilment
    {
        return $this->findOneBy([
            'submissionUuid' => $submissionUuid,
        ]);
    }

    #[\Override]
    public function ofSubmissions(array $submissionUuids): array
    {
        $fulfilments = [];
        foreach ($this->findBy([
            'submissionUuid' => $submissionUuids,
        ]) as $fulfilment) {
            $fulfilments[$fulfilment->getSubmissionUuid()] = $fulfilment;
        }

        return $fulfilments;
    }

    #[\Override]
    public function goingOut(int $limit, ?array $orderIds = null): array
    {
        $query = $this->createQueryBuilder('f')
            ->select('f', 'o', 'submission')
            ->join('f.order', 'o')
            ->join('o.submission', 'submission')
            ->where(GoingOut::CONDITION)
            ->orderBy('o.placedAt')
            ->addOrderBy('o.id')
            ->setMaxResults($limit);
        if ($orderIds !== null) {
            $query->andWhere('o.id IN (:orders)')->setParameter('orders', $orderIds);
        }
        /** @var list<Fulfilment> $fulfilments */
        $fulfilments = GoingOut::fill($query)->getQuery()->getResult();
        // The lines of all of them in one query, instead of one per order.
        $this->getEntityManager()->createQuery('SELECT o, line FROM ' . OrderInterface::class . ' o JOIN o.lines line WHERE o IN (:orders)')
            ->setParameter('orders', array_map(static fn (Fulfilment $fulfilment): string => $fulfilment->getOrder()->getId(), $fulfilments))
            ->getResult();

        return $fulfilments;
    }

    #[\Override]
    public function toReview(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        /** @var list<Fulfilment> $fulfilments */
        $fulfilments = $this->createQueryBuilder('f')
            ->join('f.order', 'o')
            ->join('o.submission', 'submission')
            ->where('f.state IN (:done) AND f.changedAt >= :from AND f.changedAt < :until AND f.reviewAskedAt IS NULL')
            ->andWhere('o.lifecycle.state IN (:kept) AND submission.progress.status <> :cancelled')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . Withdrawal::class . ' w WHERE w.order = o)')
            ->orderBy('f.changedAt')
            ->setParameter('done', FulfilmentState::done())
            ->setParameter('kept', [OrderState::Placed->value, OrderState::Paid->value])
            ->setParameter('cancelled', SubmissionStatus::Cancelled->value)
            ->setParameter('from', $from)
            ->setParameter('until', $until)
            ->getQuery()
            ->getResult();

        return $fulfilments;
    }

    #[\Override]
    public function exclusively(Fulfilment $fulfilment, \Closure $do): mixed
    {
        return RowLock::change($this->getEntityManager(), $fulfilment, static fn (): mixed => $do());
    }

    #[\Override]
    public function save(Fulfilment $fulfilment): void
    {
        $this->getEntityManager()->persist($fulfilment);
        $this->getEntityManager()->flush();
    }
}
