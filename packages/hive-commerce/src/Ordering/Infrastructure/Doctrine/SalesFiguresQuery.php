<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Ordering\Application\Report\SalesBasis;
use Yiggle\Hive\Ordering\Application\Report\SalesFiguresInterface;
use Yiggle\Hive\Ordering\Application\Report\SalesQuestion;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * @phpstan-import-type SoldRate from SalesFiguresInterface
 * @phpstan-import-type SoldForm from SalesFiguresInterface
 * @phpstan-import-type TakenBack from SalesFiguresInterface
 *
 * @internal
 */
final readonly class SalesFiguresQuery implements SalesFiguresInterface
{
    private const int BATCH = 200;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function byRate(SalesQuestion $question): array
    {
        /** @var list<SoldRate> $rows */
        $rows = $this->sold($question)
            ->select('o.currency AS currency', 'line.taxJurisdiction AS jurisdiction', 'line.taxScheme AS scheme', 'line.taxRatePpm AS ratePpm')
            ->addSelect('SUM(line.amounts.netMinor) AS net', 'SUM(line.amounts.taxMinor) AS tax', 'SUM(line.amounts.grossMinor) AS gross')
            ->join('o.lines', 'line')
            ->groupBy('o.currency', 'line.taxJurisdiction', 'line.taxScheme', 'line.taxRatePpm')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'net' => (int) $row['net'],
            'tax' => (int) $row['tax'],
            'gross' => (int) $row['gross'],
        ] + $row, $rows);
    }

    #[\Override]
    public function byForm(SalesQuestion $question): array
    {
        /** @var list<SoldForm> $rows */
        $rows = $this->sold($question)
            ->select('o.currency AS currency', 'f.uuid AS id', 'f.title AS title', 'COUNT(o.id) AS orders', 'SUM(o.totalMinor) AS gross')
            ->join('s.form', 'f')
            ->groupBy('o.currency', 'f.uuid', 'f.title')
            ->orderBy('gross', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'orders' => (int) $row['orders'],
            'gross' => (int) $row['gross'],
        ] + $row, $rows);
    }

    #[\Override]
    public function chargedBack(SalesQuestion $question): array
    {
        /** @var list<TakenBack> $rows */
        $rows = $this->visible($this->em->createQueryBuilder()->from(Order::class, 'o')->join('o.submission', 's'), $question)
            ->select('o.currency AS currency', 'COUNT(o.id) AS orders', 'SUM(o.totalMinor) AS gross')
            ->andWhere('o.lifecycle.state = :chargedBack')
            ->andWhere('o.lifecycle.chargedBackAt >= :start AND o.lifecycle.chargedBackAt < :end')
            ->setParameter('chargedBack', OrderState::ChargedBack->value)
            ->groupBy('o.currency')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'orders' => (int) $row['orders'],
            'gross' => (int) $row['gross'],
        ] + $row, $rows);
    }

    #[\Override]
    public function refunds(SalesQuestion $question): array
    {
        /** @var list<Refund> $refunds */
        $refunds = $this->visible($this->em->createQueryBuilder()->from(Refund::class, 'refund')->join('refund.order', 'o')->join('o.submission', 's'), $question)
            ->select('refund', 'o', 'line')
            ->leftJoin('o.lines', 'line')
            ->andWhere('refund.status = :refunded')
            ->andWhere('refund.settledAt >= :start AND refund.settledAt < :end')
            ->setParameter('refunded', RefundStatus::Refunded->value)
            ->orderBy('refund.settledAt', 'ASC')
            ->addOrderBy('refund.id', 'ASC')
            ->getQuery()
            ->getResult();

        return array_values(array_filter($refunds, static fn (Refund $refund): bool => ! $refund->isOfExtraPayment()));
    }

    #[\Override]
    public function orders(SalesQuestion $question): iterable
    {
        $day = $question->basis === SalesBasis::Paid ? 'o.lifecycle.paidAt' : 'o.placedAt';
        $ids = $this->sold($question)->select('o.id')->orderBy($day, 'ASC')->addOrderBy('o.id', 'ASC')->getQuery()->getSingleColumnResult();
        foreach (array_chunk($ids, self::BATCH) as $batch) {
            /** @var list<Order> $orders */
            $orders = $this->em->createQueryBuilder()
                ->select('o', 'line', 's')
                ->from(Order::class, 'o')
                ->join('o.submission', 's')
                ->leftJoin('o.lines', 'line')
                ->where('o.id IN (:batch)')
                ->setParameter('batch', $batch)
                ->orderBy($day, 'ASC')
                ->addOrderBy('o.id', 'ASC')
                ->getQuery()
                ->getResult();

            yield from $orders;
        }
    }

    /**
     * A payment that failed or never came is no sale; an order to pay by transfer is one once it is sent.
     */
    private function sold(SalesQuestion $question): QueryBuilder
    {
        $orders = $this->visible($this->em->createQueryBuilder()->from(Order::class, 'o')->join('o.submission', 's'), $question);
        if ($question->basis === SalesBasis::Paid) {
            return $orders->andWhere('o.lifecycle.paidAt >= :start AND o.lifecycle.paidAt < :end');
        }

        return $orders
            ->andWhere('o.placedAt >= :start AND o.placedAt < :end')
            ->andWhere('o.lifecycle.state IN (:sold) OR (o.lifecycle.state = :placed AND o.paymentMethod = :offline AND s.progress.status = :completed)')
            ->setParameter('sold', array_map(static fn (OrderState $state): string => $state->value, [OrderState::Paid, OrderState::PartiallyRefunded, OrderState::Refunded, OrderState::ChargedBack]))
            ->setParameter('placed', OrderState::Placed->value)
            ->setParameter('offline', OrderPaymentMethod::Offline->value)
            ->setParameter('completed', SubmissionStatus::Completed->value);
    }

    private function visible(QueryBuilder $query, SalesQuestion $question): QueryBuilder
    {
        $query->setParameter('start', $question->period->start)->setParameter('end', $question->period->end);

        return $question->hiddenForms === [] ? $query : $query->andWhere('IDENTITY(s.form) NOT IN (:hidden)')->setParameter('hidden', $question->hiddenForms);
    }
}
