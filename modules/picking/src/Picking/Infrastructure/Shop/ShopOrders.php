<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Shop;

use Yiggle\Hive\Picking\Application\Orders\BoxLabel;
use Yiggle\Hive\Picking\Application\Orders\Clues;
use Yiggle\Hive\Picking\Application\Orders\Destination;
use Yiggle\Hive\Picking\Application\Orders\GoodsToPick;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;
use Yiggle\Hive\Picking\Application\Orders\PrintsForBoxesInterface;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Shop\Application\Fulfilment\LineToSend;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderToSend;
use Yiggle\Hive\Shop\Application\Fulfilment\PackingSlipsInterface;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * The orders of our own shop.
 *
 * @internal
 */
final readonly class ShopOrders implements PrintsForBoxesInterface
{
    public const string KEY = 'shop';

    public function __construct(
        private OrdersToSendInterface $goods,
        private OrderHandlingInterface $orders,
        private LabelledParcelsInterface $labels,
        private PackingSlipsInterface $slips,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[\Override]
    public function waiting(int $limit): array
    {
        return array_map(static fn (OrderToSend $order): OrderToPick => self::order($order, null), $this->goods->waiting($limit));
    }

    #[\Override]
    public function ofOrders(array $orderIds): array
    {
        $services = $this->labels->services($orderIds);

        return array_map(static fn (OrderToSend $order): OrderToPick => self::order($order, $services[$order->id()] ?? null), $this->goods->ofOrders($orderIds));
    }

    #[\Override]
    public function send(string $orderId, PackedBox $box): void
    {
        $order = $this->goods->ofOrders([$orderId])[$orderId] ?? null;
        $units = self::byLine($box->units);
        if ($order?->way === DeliveryWay::PickUp) {
            $box->isComplete || throw PickingRefused::notComplete();
            $this->orders->move($orderId, FulfilmentState::Ready, null, $box->tellCustomer);
        } elseif ($box->withLabel && $order?->way === DeliveryWay::Send) {
            $this->labels->send($orderId, $units, true, $box->tellCustomer);
        } else {
            $this->orders->sendGoods($orderId, $units, true, $box->trackingUrl, $box->tellCustomer);
        }
    }

    #[\Override]
    public function packingSlips(array $boxes): ?string
    {
        return $this->slips->page(array_column($this->goods->ofOrders(array_map(strval(...), array_keys($boxes))), 'order'), array_map(self::byLine(...), array_filter($boxes, is_array(...))));
    }

    #[\Override]
    public function label(string $orderId): ?BoxLabel
    {
        $label = $this->labels->print([$orderId]);

        return $label === null ? null : new BoxLabel($label->content, $label->mimeType);
    }

    /**
     * @param array<int|string, int> $units
     *
     * @return array<int, int> as the shop knows its lines
     */
    private static function byLine(array $units): array
    {
        return array_combine(array_map(intval(...), array_keys($units)), $units);
    }

    private static function order(OrderToSend $order, ?string $service): OrderToPick
    {
        return new OrderToPick(
            $order->id(),
            $order->reference(),
            $order->order->getPlacedAt(),
            array_map(static fn (LineToSend $line): GoodsToPick => new GoodsToPick((string) $line->lineId, $line->label, $line->units, new Clues($line->itemId, $line->articleNumber), $line->customerText), $order->goods),
            new Destination($order->customer(), [], $order->method, $service, $order->way === DeliveryWay::PickUp),
            $order->locale,
        );
    }
}
