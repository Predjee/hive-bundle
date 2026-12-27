<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * Goods of an order left for the customer, or came back into the box because sending was undone. Dispatched before the change is stored, for
 * who keeps count of the shelves.
 *
 * @api
 */
final readonly class GoodsMovedEvent
{
    /**
     * @param array<string, int> $units    by item, for a set those of its parts
     * @param bool               $cameBack false when they left
     */
    public function __construct(
        public OrderInterface $order,
        public array $units,
        public bool $cameBack = false,
    ) {
    }
}
