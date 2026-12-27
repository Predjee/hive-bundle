<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickedProduct;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Picking\Domain\Repository\ShelfPlaceRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\LineToSend;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderToSend;

/**
 * Puts what waits in boxes. A set is picked by its parts, unless it has a place on a shelf itself: then somebody packed it beforehand.
 *
 * @internal
 */
final readonly class StartRound
{
    public function __construct(
        private OrdersToSendInterface $goods,
        private PickRoundRepositoryInterface $rounds,
        private SetPartsInterface $sets,
        private ShelfPlaceRepositoryInterface $places,
        private ProductCards $cards,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<string> $orderIds
     *
     * @throws PickingRefused
     */
    public function with(array $orderIds, ?int $pickerId): PickRound
    {
        $waiting = $this->goods->ofOrders($orderIds);
        if ($waiting === []) {
            throw PickingRefused::nothingToPick();
        }
        $sets = $this->setsIn(array_merge(...array_values(array_map(static fn (OrderToSend $order): array => $order->goods, $waiting))));
        $round = new PickRound($pickerId, $this->clock->now());
        foreach ($waiting as $order) {
            $box = $round->add($order->order);
            foreach ($order->goods as $goods) {
                $this->put($box, $goods, $sets[$goods->itemId ?? ''] ?? [], $order->locale);
            }
        }
        $this->rounds->add($round);

        return $round;
    }

    /**
     * @param array<string, int> $parts
     */
    private function put(PickOrder $box, LineToSend $goods, array $parts, string $locale): void
    {
        if ($parts === []) {
            $box->add($goods->lineId, new PickedProduct($goods->itemId, $goods->label, $goods->articleNumber), $goods->units, 1, $goods->customerText);

            return;
        }
        $cards = $this->cards->of(array_map(strval(...), array_keys($parts)), $locale);
        foreach ($parts as $partId => $perUnit) {
            $card = $cards[$partId] ?? null;
            $box->add($goods->lineId, new PickedProduct((string) $partId, $card->label ?? $goods->label, $card?->articleNumber), $goods->units * $perUnit, $perUnit, $goods->customerText);
        }
    }

    /**
     * @param list<LineToSend> $goods
     *
     * @return array<string, array<string, int>> the units of each part, by set
     */
    private function setsIn(array $goods): array
    {
        $itemIds = array_values(array_unique(array_filter(array_column($goods, 'itemId'))));
        $sets = $itemIds === [] ? [] : $this->sets->of($itemIds);

        return array_diff_key($sets, $this->places->of(array_map(strval(...), array_keys($sets))));
    }
}
