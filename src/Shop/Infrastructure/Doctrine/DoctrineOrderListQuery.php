<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListQueryInterface;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListView;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * @internal
 */
final readonly class DoctrineOrderListQuery implements OrderListQueryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private OrdersElsewhereInterface $elsewhere,
    ) {
    }

    #[\Override]
    public function page(OrderListView $view, string $search, array $deniedForms, int $page, int $limit): array
    {
        /** @var list<OrderInterface> $orders */
        $orders = $this->filtered($view, $search, $deniedForms)
            ->select('o', 'submission')
            ->orderBy('o.placedAt', $view === OrderListView::ToDo ? 'ASC' : 'DESC')
            ->addOrderBy('o.id', $view === OrderListView::ToDo ? 'ASC' : 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        $fulfilments = $this->em->getRepository(Fulfilment::class)->findBy([
            'order' => $orders,
        ]);
        $byOrder = array_combine(array_map(static fn (Fulfilment $fulfilment): string => $fulfilment->getOrderId(), $fulfilments), $fulfilments);

        return array_map(static fn (OrderInterface $order): array => [
            'order' => $order,
            'fulfilment' => $byOrder[$order->getId()] ?? null,
        ], $orders);
    }

    #[\Override]
    public function count(OrderListView $view, string $search, array $deniedForms): int
    {
        return (int) $this->filtered($view, $search, $deniedForms)->select('COUNT(o.id)')->getQuery()->getSingleScalarResult();
    }

    /**
     * @param list<string> $deniedForms
     */
    private function filtered(OrderListView $view, string $search, array $deniedForms): QueryBuilder
    {
        $query = $this->em->createQueryBuilder()
            ->from(OrderInterface::class, 'o')
            ->join('o.submission', 'submission')
            ->join('submission.form', 'form')
            ->leftJoin(Fulfilment::class, 'f', Join::WITH, 'f.order = o')
            ->where('form.kind = :checkout OR f.order IS NOT NULL')
            ->setParameter('checkout', CheckoutFormKind::KEY);
        if ($deniedForms !== []) {
            $query->andWhere('form.uuid NOT IN (:denied)')->setParameter('denied', $deniedForms);
        }
        if ($search !== '') {
            $query->andWhere('LOWER(o.billing.name) LIKE :search OR LOWER(o.customer.companyName) LIKE :search OR LOWER(submission.answers.searchText) LIKE :search')
                ->setParameter('search', '%' . addcslashes(mb_strtolower($search), '%_\\') . '%');
        }

        return $this->inView($query, $view);
    }

    private function inView(QueryBuilder $query, OrderListView $view): QueryBuilder
    {
        $paid = [OrderState::Paid->value, OrderState::PartiallyRefunded->value];

        return match ($view) {
            OrderListView::All => $query,
            OrderListView::Unpaid => $query->andWhere('o.lifecycle.state = :state AND o.totalMinor > 0')->setParameter('state', OrderState::Placed->value),
            OrderListView::ToDo => $query->andWhere('(f.state = :open AND submission.progress.status <> :cancelled AND (o.lifecycle.state IN (:paid) OR (o.lifecycle.state = :placed AND (o.totalMinor = 0 OR (f.beforePayment = true AND o.paymentMethod = :offline))))) OR (o.lifecycle.state IN (:kept) AND EXISTS (SELECT 1 FROM ' . Withdrawal::class . ' w WHERE w.order = o AND w.settledAt IS NULL)) OR o.id IN (:stuck)')->setParameter('stuck', $this->elsewhere->stuckOrderIds())->setParameter('placed', OrderState::Placed->value)->setParameter('offline', OrderPaymentMethod::Offline->value)->setParameter('cancelled', SubmissionStatus::Cancelled->value)->setParameter('kept', [OrderState::Placed->value, ...$paid])->setParameter('open', FulfilmentState::Open->value)->setParameter('paid', $paid),
            OrderListView::Ready => $query->andWhere('f.state = :ready')->setParameter('ready', FulfilmentState::Ready->value),
            OrderListView::Done => $query->andWhere('f.state IN (:done)')->setParameter('done', FulfilmentState::done()),
        };
    }
}
