<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Yiggle\Hive\Picking\Domain\Model\PickGoods;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\Repository\ShelfPlaceRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderToSend;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Shop\Domain\DeliveryWay;

/**
 * A round as somebody walks it: every product once, in the order of the shelves, and what goes in which box.
 *
 * @internal
 */
final readonly class RoundSheet
{
    public function __construct(
        private ProductCards $cards,
        private ShelfPlaceRepositoryInterface $places,
        private OrdersToSendInterface $goods,
        private EditorsInterface $editors,
        private LabelledParcelsInterface $labels,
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
        $cards = $this->cards->of($itemIds, $locale);
        // A variant without a place of its own lies where its product lies.
        $places = $this->places->of(array_values(array_unique([...$itemIds, ...array_column($cards, 'productId')])));
        $rows = array_map(static function (array $goods) use ($cards, $places): array {
            $itemId = $goods[0]->getItemId() ?? '';
            $card = $cards[$itemId] ?? null;

            return self::stop($goods, $card, $places[$itemId] ?? $places[$card->productId ?? ''] ?? null);
        }, array_values($stops));
        usort($rows, static fn (array $a, array $b): int => [$a['place'] === null, 0] <=> [$b['place'] === null, 0] ?: strnatcasecmp($a['place'] . ' ' . $a['label'], $b['place'] . ' ' . $b['label']));

        return $rows;
    }

    /**
     * @param non-empty-list<PickGoods> $goods of one product
     *
     * @return array{key: string, place: string|null, label: string, number: string|null, barcode: string|null, picture: string|null, units: int, picked: int, settled: bool, boxes: list<array{box: int, units: int, picked: int, text: string|null}>}
     */
    private static function stop(array $goods, ?ProductCard $card, ?string $place): array
    {
        return [
            'key' => $goods[0]->product(),
            'place' => $place,
            'label' => $goods[0]->getLabel(),
            'number' => $goods[0]->getArticleNumber(),
            'barcode' => $card?->barcode,
            'picture' => $card?->picture,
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
        $outgoing = $this->goods->ofOrders($orderIds);
        $services = $this->labels->services($orderIds);

        return array_map(static fn (PickOrder $order): array => self::box($order, $outgoing[$order->getOrderId()] ?? null, $services[$order->getOrderId()] ?? null), $round->orders());
    }

    /**
     * @param OrderToSend|null $goes null when nothing of it has to go any more
     *
     * @return array<string, mixed>
     */
    private static function box(PickOrder $order, ?OrderToSend $goes, ?string $service): array
    {
        $submission = $order->getOrder()->getSubmission();

        return [
            'id' => $order->getOrderId(),
            'submission' => $submission->getUuid(),
            'box' => $order->getBox(),
            'reference' => $submission->getReference(),
            'customer' => $order->getOrder()->getCustomer()->companyName ?? $order->getOrder()->getBilling()->name,
            'method' => $goes?->method,
            'service' => $service,
            'pickedUp' => $goes?->way === DeliveryWay::PickUp,
            // Cancelled, paid back or sent from another screen: what is in the box goes back on the shelf.
            'ended' => $goes === null,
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
