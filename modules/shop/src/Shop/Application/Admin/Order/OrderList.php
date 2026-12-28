<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderProgress;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;

/**
 * The rows of *Sales > Orders*.
 *
 * @internal
 */
final readonly class OrderList
{
    public function __construct(
        private OrderListQueryInterface $query,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        private WithdrawalRepositoryInterface $withdrawals,
        private OrdersElsewhereInterface $elsewhere,
        private ParcelRepositoryInterface $parcels,
    ) {
    }

    /**
     * @param list<string> $deniedForms
     *
     * @return array{rows: list<array<string, string|bool|null>>, total: int, counts: list<array{key: string, label: string, count: int}>}
     */
    public function page(OrderListView $view, string $search, array $deniedForms, int $page, int $limit, string $locale): array
    {
        $counts = array_map(fn (OrderListView $each): array => [
            'key' => $each->value,
            'label' => $this->translator->trans($each->label(), [], 'admin', $locale),
            'count' => $this->query->count($each, $search, $deniedForms),
        ], OrderListView::cases());

        $rows = $this->query->page($view, $search, $deniedForms, $page, $limit);
        $withdrawn = $this->withdrawals->openAmong(array_map(static fn (array $row): string => (string) $row['order']->getId(), $rows));
        $stuck = $this->elsewhere->stuckOrderIds();
        $parcels = $this->parcels->ofSubmissions(array_map(static fn (array $row): string => $row['order']->getSubmission()->getUuid(), $rows));

        return [
            'rows' => array_map(fn (array $row): array => [
                ...$this->row($row['order'], $row['fulfilment'], isset($parcels[$row['order']->getSubmission()->getUuid()]), $locale),
                'withdrawn' => \in_array($row['order']->getId(), $withdrawn, true),
                'notPassedOn' => \in_array($row['order']->getId(), $stuck, true),
            ], $rows),
            'total' => array_column($counts, 'count', 'key')[$view->value],
            'counts' => $counts,
        ];
    }

    /**
     * @return array<string, string|bool|null>
     */
    private function row(OrderInterface $order, ?Fulfilment $fulfilment, bool $hasParcels, string $locale): array
    {
        $submission = $order->getSubmission();

        return [
            'id' => $submission->getUuid(),
            'reference' => $submission->getReference(),
            'customer' => $order->getCustomer()->companyName ?? $order->getBilling()->name,
            'placedAt' => $order->getPlacedAt()->format(\DATE_ATOM),
            'amount' => $this->money->format($order->getTotal()->minor, $order->getCurrency(), $locale),
            'method' => $fulfilment?->getMethod(),
            'stateKey' => OrderProgress::isCancelled($order) && ! \in_array($order->getState(), [OrderState::Refunded, OrderState::ChargedBack], true) ? OrderState::Cancelled->value : $order->getState()->value,
            'mayGoOut' => OrderProgress::mayGoOut($order, $fulfilment),
            'fulfilmentKey' => $fulfilment === null ? null : $fulfilment->getWay()->value . '_' . ($hasParcels && $fulfilment->getState() === FulfilmentState::Open ? 'partly' : $fulfilment->getState()->value),
        ];
    }
}
