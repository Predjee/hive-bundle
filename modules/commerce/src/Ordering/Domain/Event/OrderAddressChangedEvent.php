<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * An editor corrected where the goods of an order go, dispatched synchronously after it is stored. What it is billed to stays as it was.
 *
 * @api
 */
final readonly class OrderAddressChangedEvent
{
    public function __construct(
        public OrderInterface $order,
    ) {
    }
}
