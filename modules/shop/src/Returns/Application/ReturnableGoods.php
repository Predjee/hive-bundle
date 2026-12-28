<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Ordering\Application\Refund\RefundedUnitsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;

/**
 * What of an order a customer has, and did not send back yet.
 *
 * @internal
 */
final readonly class ReturnableGoods
{
    public function __construct(
        private OrderedGoods $goods,
        private ParcelRepositoryInterface $parcels,
        private FulfilmentRepositoryInterface $fulfilments,
        private ReturnRepositoryInterface $returns,
        private RefundedUnitsInterface $refunded,
    ) {
    }

    /**
     * @return list<GoodsLeft>
     */
    public function of(OrderInterface $order): array
    {
        $returned = $this->unitsReturned($order);
        $refunded = $this->refunded->of($order);
        $left = [];
        foreach ($this->sent($order) as $sent) {
            // Money that went back is for units that never went out first, then for units that came back or that nobody wants to see again.
            $refundedOfSent = max(0, ($refunded[$sent->id()] ?? 0) - ($sent->line->getQuantity() - $sent->units));
            $units = $sent->units - max($returned[$sent->id()] ?? 0, $refundedOfSent);
            if ($units > 0) {
                $left[] = new GoodsLeft($sent->line, $units);
            }
        }

        return $left;
    }

    /**
     * Without what the terms of the product keep out of the right to withdraw.
     *
     * @return list<GoodsLeft>
     */
    public function forCustomer(OrderInterface $order): array
    {
        return array_values(array_filter($this->of($order), fn (GoodsLeft $left): bool => ! $this->goods->isExcludedFromWithdrawal($left->line)));
    }

    /**
     * Whether nothing the customer got stays with them, so what they paid for the delivery goes back too.
     */
    public function allCameBack(OrderInterface $order): bool
    {
        $returned = $this->unitsReturned($order);

        return array_all($this->goods->linesOf($order), static fn (OrderLineInterface $line): bool => ($returned[(int) $line->getId()] ?? 0) >= $line->getQuantity());
    }

    /**
     * @return array<int, int> by the id of the line
     */
    private function unitsReturned(OrderInterface $order): array
    {
        $units = [];
        foreach ($this->returns->ofSubmission($order->getSubmission()->getUuid()) as $return) {
            foreach ($return->getState() === ReturnState::Cancelled ? [] : $return->units() as $line => $number) {
                $units[$line] = ($units[$line] ?? 0) + $number;
            }
        }

        return $units;
    }

    /**
     * @return list<GoodsLeft>
     */
    private function sent(OrderInterface $order): array
    {
        $uuid = $order->getSubmission()->getUuid();
        $parcels = $this->parcels->ofSubmission($uuid);
        $isWithCustomer = \in_array($this->fulfilments->ofSubmission($uuid)?->getState()->value, FulfilmentState::done(), true);

        return array_map(static fn (OrderLineInterface $line): GoodsLeft => new GoodsLeft($line, $parcels === []
            ? ($isWithCustomer ? $line->getQuantity() : 0)
            : array_sum(array_map(static fn (Parcel $parcel): int => $parcel->unitsOf((int) $line->getId()), $parcels))), $this->goods->linesOf($order));
    }
}
