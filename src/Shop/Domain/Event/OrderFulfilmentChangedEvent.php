<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * An editor sent the goods of an order, got them ready, handed them over or put that back. Dispatched synchronously, once
 * per change, after it is stored.
 *
 * @api
 */
final readonly class OrderFulfilmentChangedEvent
{
    public function __construct(
        public OrderInterface $order,
        public DeliveryWay $way,
        public FulfilmentState $state,
        public \DateTimeImmutable $changedAt,
        public ?string $trackingUrl = null,
    ) {
    }
}
