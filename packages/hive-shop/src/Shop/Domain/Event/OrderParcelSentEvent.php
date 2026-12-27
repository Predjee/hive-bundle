<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * A part of an order went out while the rest follows. When everything went, OrderFulfilmentChangedEvent tells it.
 *
 * @api
 */
final readonly class OrderParcelSentEvent
{
    /**
     * @internal the shop dispatches it
     */
    public function __construct(
        public OrderInterface $order,
        public \DateTimeImmutable $sentAt,
        public ?string $trackingUrl = null,
    ) {
    }
}
