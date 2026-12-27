<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Yiggle\Hive\Picking\Application\Items\Item;
use Yiggle\Hive\Picking\Application\Items\ItemsInterface;
use Yiggle\Hive\Picking\Application\Orders\AllOrders;
use Yiggle\Hive\Picking\Application\Orders\OrdersOutOfReach;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Picking\Domain\Model\PickGoods;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * A round as somebody walks it: every product once, in the order of the shelves, and what goes in which box.
 *
 * @internal
 */
final readonly class RoundSheet
{
    public function __construct(
        private ItemsInterface $items,
        private ShelfPlacesInterface $places,
        private AllOrders $orders,
        private EditorsInterface $editors,
    ) {
    }

    /**
     * @return array{id: string, startedAt: string, picker: string|null, finished: bool, products: list<array<string, mixed>>, orders: list<array<string, mixed>>}
     */
    public function of(PickRound $round, string $locale): array
    {
        $pickerId = $round->getPickerId();

        return [
            'id' => $round->getId(),
            'startedAt' => $round->getStartedAt()->format(\DATE_ATOM),
            'picker' => $pickerId === null ? null : $this->editors->namesOf([$pickerId])[$pickerId] ?? null,
            'finished' => $round->isFinished(),
            'products' => $this->products($round, $locale),
            'orders' => $this->orders($round),
        ];
    }

    /**
     * @return list<array<string, mixed>> what has no place comes last
     */
    private function products(PickRound $round, string $locale): array
    {
        $stops = [];
        foreach ($round->orders() as $order) {
            foreach ($order->goods() as $goods) {
                $stops[$goods->product()][] = $goods;
            }
        }
        $itemIds = array_values(array_unique(array_filter(array_map(static fn (array $goods): ?string => $goods[0]->getItemId(), array_values($stops)))));
        $items = $this->items->of($itemIds, $locale);
        // A variant without a place of its own lies where its product lies.
        $places = $this->places->of(array_values(array_unique([...$itemIds, ...array_column($items, 'productId')])));
        $rows = array_map(static function (array $goods) use ($items, $places): array {
            $itemId = $goods[0]->getItemId() ?? '';
            $item = $items[$itemId] ?? null;

            return self::stop($goods, $item, $places[$itemId] ?? $places[$item->productId ?? ''] ?? $goods[0]->getPlace());
        }, array_values($stops));
        usort($rows, static fn (array $a, array $b): int => [$a['place'] === null, 0] <=> [$b['place'] === null, 0] ?: strnatcasecmp($a['place'] . ' ' . $a['label'], $b['place'] . ' ' . $b['label']));

        return $rows;
    }

    /**
     * @param non-empty-list<PickGoods> $goods of one product
     *
     * @return array{key: string, place: string|null, label: string, number: string|null, barcode: string|null, picture: string|null, units: int, picked: int, settled: bool, boxes: list<array{box: int, units: int, picked: int, text: string|null}>}
     */
    private static function stop(array $goods, ?Item $item, ?string $place): array
    {
        return [
            'key' => $goods[0]->product(),
            'place' => $place,
            'label' => $goods[0]->getLabel(),
            'number' => $goods[0]->getArticleNumber(),
            'barcode' => $item->barcode ?? $goods[0]->getBarcode(),
            'picture' => $item->picture ?? $goods[0]->getPicture(),
            'units' => array_sum(array_map(static fn (PickGoods $one): int => $one->getUnits(), $goods)),
            'picked' => array_sum(array_map(static fn (PickGoods $one): int => $one->getPicked(), $goods)),
            'settled' => array_all($goods, static fn (PickGoods $one): bool => $one->isSettled()),
            'boxes' => array_map(static fn (PickGoods $one): array => [
                'box' => $one->getOrder()->getBox(),
                'units' => $one->getUnits(),
                'picked' => $one->getPicked(),
                'text' => $one->getCustomerText(),
            ], $goods),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function orders(PickRound $round): array
    {
        $orderIds = array_map(static fn (PickOrder $order): string => $order->getOrderId(), $round->orders());
        try {
            $outgoing = $this->orders->ofOrders($orderIds);
        } catch (OrdersOutOfReach) {
            $outgoing = null;
        }

        return array_map(static fn (PickOrder $order): array => self::box($order, $outgoing[$order->getOrderId()] ?? null, $outgoing !== null), $round->orders());
    }

    /**
     * @param OrderToPick|null $goes null when nothing of it has to go any more
     *
     * @return array<string, mixed>
     */
    private static function box(PickOrder $order, ?OrderToPick $goes, bool $isSure): array
    {
        return [
            'id' => $order->getOrderId(),
            'box' => $order->getBox(),
            'reference' => $order->getReference(),
            'customer' => $goes?->to->customer,
            'method' => $goes?->to->method,
            'service' => $goes?->to->service,
            'pickedUp' => $goes?->to->isCollected === true,
            // Cancelled, paid back or sent from another screen: what is in the box goes back on the shelf.
            'ended' => $isSure && $goes === null,
            'picked' => $order->isPicked(),
            'complete' => $order->isComplete(),
            'goods' => array_map(static fn (PickGoods $goods): array => [
                'label' => $goods->getLabel(),
                'units' => $goods->getUnits(),
                'picked' => $goods->getPicked(),
                'text' => $goods->getCustomerText(),
            ], $order->goods()),
        ];
    }
}
