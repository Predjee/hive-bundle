<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Shop;

use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Warehouse\Application\Goods\WaitingUnitsInterface;

/**
 * @internal
 */
final readonly class SoldInTheShop implements WaitingUnitsInterface
{
    /**
     * With more orders than this still to send, nobody asks why the shelves differ.
     */
    private const int MOST = 1000;

    public function __construct(
        private OrdersToSendInterface $orders,
        private SetPartsInterface $sets,
    ) {
    }

    #[\Override]
    public function of(array $itemIds): array
    {
        $waiting = [];
        foreach ($this->orders->waiting(self::MOST) as $order) {
            foreach ($order->goods as $goods) {
                if ($goods->itemId !== null) {
                    $waiting[$goods->itemId] = ($waiting[$goods->itemId] ?? 0) + $goods->units;
                }
            }
        }

        return array_intersect_key($this->sets->withParts($waiting), array_flip($itemIds));
    }
}
