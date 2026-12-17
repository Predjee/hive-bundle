<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * An order cancelled before any money came in, dispatched synchronously after it is stored. A failed online payment
 * cancels its order without this event.
 *
 * @api
 */
final readonly class OrderCancelledEvent
{
    public function __construct(
        public OrderInterface $order,
    ) {
    }
}
