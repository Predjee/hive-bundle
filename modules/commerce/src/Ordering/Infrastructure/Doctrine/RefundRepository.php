<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class RefundRepository implements RefundRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function forOrder(OrderInterface $order): array
    {
        return $this->forOrders([$order])[$order->getId()] ?? [];
    }

    #[\Override]
    public function forOrders(array $orders): array
    {
        /** @var list<Refund> $refunds */
        $refunds = $this->em->createQueryBuilder()
            ->select('refund')
            ->from(Refund::class, 'refund')
            ->where('refund.order IN (:orders)')
            ->setParameter('orders', array_map(static fn (OrderInterface $order): string => $order->getId(), $orders))
            ->orderBy('refund.sequence', 'ASC')
            ->getQuery()
            // Another request may have changed a refund this entity manager already holds.
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();
        $byOrder = [];
        foreach ($refunds as $refund) {
            $byOrder[$refund->getOrder()->getId()][] = $refund;
        }

        return $byOrder;
    }

    #[\Override]
    public function hasRefunded(SubmissionInterface $submission): bool
    {
        $found = $this->em->createQueryBuilder()
            ->select('refund.id')
            ->from(Refund::class, 'refund')
            ->join('refund.order', 'o')
            ->where('o.submission = :submission')
            ->andWhere('refund.status = :refunded')
            ->setParameter('submission', $submission->getUuid())
            ->setParameter('refunded', RefundStatus::Refunded->value)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $found !== null;
    }

    #[\Override]
    public function reserve(OrderInterface $order, string $idempotencyKey, \Closure $create): RefundInterface
    {
        // A second request waits until the first has stored its refund.
        return RowLock::change($this->em, $order, function () use ($order, $idempotencyKey, $create): RefundInterface {
            $earlier = $this->forOrder($order);
            foreach ($earlier as $refund) {
                if ($refund->getIdempotencyKey() === $idempotencyKey) {
                    return $refund;
                }
            }
            $refund = $create($earlier);
            $this->em->persist($refund);

            return $refund;
        });
    }

    #[\Override]
    public function save(RefundInterface $refund): void
    {
        $this->em->persist($refund);
        $this->em->flush();
    }
}
