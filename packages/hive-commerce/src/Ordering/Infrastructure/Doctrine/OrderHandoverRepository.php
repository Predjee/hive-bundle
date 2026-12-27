<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;

/**
 * @internal
 */
final readonly class OrderHandoverRepository implements OrderHandoverRepositoryInterface
{
    private const int BATCH = 50;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function add(OrderHandover $handover): void
    {
        $this->em->persist($handover);
    }

    #[\Override]
    public function due(array $systems, \DateTimeImmutable $now, ?string $orderId = null): array
    {
        if ($systems === []) {
            return [];
        }
        $due = $this->handovers()
            ->andWhere('h.system IN (:systems)')
            ->andWhere('h.nextTryAt <= :now')
            ->andWhere('h.problem IS NULL')
            // The same rule as OrderHandover::isBehind().
            ->andWhere('h.again = true OR h.told IS NULL OR h.told <> o.lifecycle.state')
            ->andWhere('h.again = true OR h.told IS NOT NULL OR o.lifecycle.state <> :cancelled')
            ->andWhere('h.again = true OR o.lifecycle.state <> :placed OR o.paymentMethod = :offline OR o.totalMinor = 0')
            ->setParameter('systems', $systems)
            ->setParameter('now', $now, Types::DATETIME_IMMUTABLE)
            ->setParameter('cancelled', OrderState::Cancelled->value)
            ->setParameter('placed', OrderState::Placed->value)
            ->setParameter('offline', OrderPaymentMethod::Offline->value)
            ->orderBy('h.nextTryAt', 'ASC')
            ->setMaxResults(self::BATCH);
        if ($orderId !== null) {
            $due->andWhere('h.order = :order')->setParameter('order', $orderId);
        }

        return $due->getQuery()->getResult();
    }

    #[\Override]
    public function claim(OrderHandover $handover, \DateTimeImmutable $until): bool
    {
        $claimed = $this->em->createQueryBuilder()
            ->update(OrderHandover::class, 'h')
            ->set('h.nextTryAt', ':until')
            ->andWhere('h.id = :id')
            ->andWhere('h.nextTryAt = :known')
            ->setParameter('until', $until, Types::DATETIME_IMMUTABLE)
            ->setParameter('known', $handover->getNextTryAt(), Types::DATETIME_IMMUTABLE)
            ->setParameter('id', $handover->getId())
            ->getQuery()
            ->execute();
        if ($claimed !== 1) {
            return false;
        }
        $this->em->refresh($handover);
        $this->em->refresh($handover->getOrder());

        return true;
    }

    #[\Override]
    public function save(OrderHandover $handover): void
    {
        $this->em->persist($handover);
        $this->em->flush();
    }

    #[\Override]
    public function remove(OrderHandover $handover): void
    {
        $this->em->remove($handover);
        $this->em->flush();
    }

    #[\Override]
    public function tellAgain(string $orderId): void
    {
        $this->em->createQueryBuilder()
            ->update(OrderHandover::class, 'h')
            ->set('h.again', ':again')
            ->andWhere('h.order = :order')
            ->andWhere('h.told IS NOT NULL')
            ->setParameter('again', true, Types::BOOLEAN)
            ->setParameter('order', $orderId)
            ->getQuery()
            ->execute();
    }

    #[\Override]
    public function ofOrder(string $orderId): array
    {
        return $this->handovers()
            ->andWhere('h.order = :order')
            ->setParameter('order', $orderId)
            ->orderBy('h.system', 'ASC')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function countStuck(): array
    {
        $rows = $this->stuck()
            ->select('h.system AS system', 'COUNT(h.id) AS orders')
            ->groupBy('h.system')
            ->orderBy('h.system', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(\intval(...), array_column($rows, 'orders', 'system'));
    }

    #[\Override]
    public function stuckSubmissionsOf(string $formUuid): array
    {
        $rows = $this->stuck()
            ->select('DISTINCT IDENTITY(o.submission) AS submission')
            ->join('o.submission', 's')
            ->andWhere('IDENTITY(s.form) = :form')
            ->setParameter('form', $formUuid)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'submission');
    }

    /**
     * The same rule as OrderHandover::isStuck().
     */
    private function stuck(): QueryBuilder
    {
        return $this->handovers()
            ->andWhere('h.problem IS NOT NULL OR h.attempts >= :limit')
            ->setParameter('limit', OrderHandover::STUCK_AFTER);
    }

    private function handovers(): QueryBuilder
    {
        return $this->em->createQueryBuilder()
            ->select('h', 'o')
            ->from(OrderHandover::class, 'h')
            ->join('h.order', 'o');
    }
}
