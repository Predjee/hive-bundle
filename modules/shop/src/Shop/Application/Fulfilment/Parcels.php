<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Application\Refund\RefundedUnitsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shop\Application\Shipping\ParcelLabels;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;

/**
 * What went out of an order, and what still has to.
 *
 * @internal
 */
final readonly class Parcels
{
    public function __construct(
        private ParcelRepositoryInterface $parcels,
        private OrderedGoods $goods,
        private ParcelLabels $labels,
        private RefundedUnitsInterface $refunded,
        private GoodsTraffic $traffic,
    ) {
    }

    /**
     * @return list<Parcel> the first one sent first
     */
    public function of(OrderInterface $order): array
    {
        return $this->parcels->ofSubmission($order->getSubmission()->getUuid());
    }

    /**
     * What a customer got the money back for is not sent, starting with what did not go out yet.
     *
     * @return list<GoodsLeft>
     */
    public function left(OrderInterface $order): array
    {
        return $this->leftOf([$order])[$order->getId()] ?? [];
    }

    /**
     * For many orders at once.
     *
     * @param list<OrderInterface> $orders
     *
     * @return array<string, list<GoodsLeft>> by order
     */
    public function leftOf(array $orders): array
    {
        $parcels = $this->parcels->ofSubmissions(array_map(static fn (OrderInterface $order): string => $order->getSubmission()->getUuid(), $orders));
        $refunded = $this->refunded->ofOrders($orders);
        $lines = $this->goods->linesPerOrder($orders);
        $left = [];
        foreach ($orders as $order) {
            $left[$order->getId()] = self::unsent($lines[$order->getId()] ?? [], $refunded[$order->getId()] ?? [], $parcels[$order->getSubmission()->getUuid()] ?? []);
        }

        return $left;
    }

    /**
     * @param list<OrderLineInterface> $lines
     * @param array<int, int>          $refunded units by line
     * @param list<Parcel>             $parcels
     *
     * @return list<GoodsLeft>
     */
    private static function unsent(array $lines, array $refunded, array $parcels): array
    {
        $left = [];
        foreach ($lines as $line) {
            $id = (int) $line->getId();
            $units = $line->getQuantity() - ($refunded[$id] ?? 0) - array_sum(array_map(static fn (Parcel $parcel): int => $parcel->unitsOf($id), $parcels));
            if ($units > 0) {
                $left[] = new GoodsLeft($line, $units);
            }
        }

        return $left;
    }

    /**
     * What still has to go, else everything that went.
     *
     * @return list<PackedItem>
     */
    public function toPack(OrderInterface $order): array
    {
        return PackedItem::left($this->left($order)) ?: PackedItem::of($this->goods->linesOf($order));
    }

    /**
     * @param array<int, int> $units in the box, by the id of the line
     *
     * @return array{list<PackedItem>, list<PackedItem>} what is in it, and what comes later
     */
    public function packed(OrderInterface $order, array $units): array
    {
        $inBox = [];
        $later = [];
        foreach ($this->left($order) as $left) {
            $going = max(0, min($left->units, $units[$left->id()] ?? 0));
            $inBox[] = new GoodsLeft($left->line, $going);
            $later[] = new GoodsLeft($left->line, $left->units - $going);
        }
        $hasUnits = static fn (GoodsLeft $left): bool => $left->units > 0;

        return [PackedItem::left(array_values(array_filter($inBox, $hasUnits))), PackedItem::left(array_values(array_filter($later, $hasUnits)))];
    }

    /**
     * @param array<int, int>|null $units by the id of the line; null for everything that is left
     *
     * @throws FulfilmentNotPossible when nothing goes in
     */
    public function pack(OrderInterface $order, ?array $units, \DateTimeImmutable $at, ?string $trackingUrl): void
    {
        $contents = [];
        foreach ($this->left($order) as $left) {
            $going = $units === null ? $left->units : max(0, min($left->units, $units[$left->id()] ?? 0));
            if ($going > 0) {
                $contents[] = [
                    'line' => $left->id(),
                    'units' => $going,
                    'label' => $left->line->getLabel(),
                ];
            }
        }
        if ($contents === [] && $units !== null) {
            throw FulfilmentNotPossible::emptyParcel();
        }
        $this->parcels->add(new Parcel($order, $contents, $at, $trackingUrl));
        $this->traffic->moved($order, array_column($contents, 'units', 'line'));
    }

    /**
     * @return bool whether there was one
     */
    public function takeBackLast(OrderInterface $order): bool
    {
        $parcels = $this->of($order);
        $last = $parcels[array_key_last($parcels) ?? 0] ?? null;
        if ($last !== null) {
            $this->labels->cancel($last);
            $this->parcels->remove($last);
            $this->traffic->moved($order, $this->unitsIn($order, $last), true);
        }

        return $last !== null;
    }

    /**
     * Units by the id of the line, taken from the lines in their order.
     *
     * @param array<string, int> $units by article number
     *
     * @return array<int, int>
     */
    public function perLine(OrderInterface $order, array $units): array
    {
        $perLine = [];
        foreach ($this->left($order) as $left) {
            $number = (string) $left->line->getArticleNumber();
            $perLine[$left->id()] = min($left->units, $units[$number] ?? 0);
            $units[$number] = ($units[$number] ?? 0) - $perLine[$left->id()];
        }

        return $perLine;
    }

    /**
     * What a customer comes for never goes in a parcel.
     */
    public function handedOver(OrderInterface $order, bool $takenBack): void
    {
        $this->traffic->moved($order, array_column(array_map(static fn (GoodsLeft $left): array => [
            'line' => $left->id(),
            'units' => $left->units,
        ], $this->left($order)), 'units', 'line'), $takenBack);
    }

    /**
     * @return array<int, int> by the id of the line
     */
    private function unitsIn(OrderInterface $order, Parcel $parcel): array
    {
        $units = [];
        foreach ($this->goods->linesOf($order) as $line) {
            $units[(int) $line->getId()] = $parcel->unitsOf((int) $line->getId());
        }

        return $units;
    }
}
