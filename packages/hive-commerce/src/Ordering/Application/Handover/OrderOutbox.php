<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;

/**
 * Notes with a new order which systems have to hear of it, in the same write. Orders from before a system was connected
 * stay out of it.
 *
 * @internal
 */
final readonly class OrderOutbox
{
    public function __construct(
        private ConnectedOrders $systems,
        private OrderHandoverRepositoryInterface $handovers,
        private ClockInterface $clock,
    ) {
    }

    public function note(Order $order): void
    {
        foreach ($this->systems->names() as $system) {
            $this->handovers->add(new OrderHandover($order, $system, $this->clock->now()));
        }
    }
}
