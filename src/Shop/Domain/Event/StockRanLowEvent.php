<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\LowItem;

/**
 * An order took the last units above what its product type calls *Running low at*. Dispatched synchronously, at most once
 * per order, after the units left the stock. Changing a count by hand never dispatches it.
 *
 * @api
 */
final readonly class StockRanLowEvent
{
    /**
     * @param non-empty-list<LowItem> $items
     */
    public function __construct(
        public OrderInterface $order,
        public array $items,
    ) {
    }
}
