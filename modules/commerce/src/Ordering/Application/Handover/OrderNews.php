<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders;
use Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems;
use Yiggle\Hive\Ordering\Domain\Event\OrderAddressChangedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderCancelledEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;

/**
 * Tells the other systems right away. What is missed here goes with the next round of the schedule.
 *
 * @internal
 */
final readonly class OrderNews
{
    public function __construct(
        private ConnectedOrders $systems,
        private OrderHandoverRepositoryInterface $handovers,
        private MessageBusInterface $bus,
    ) {
    }

    #[AsEventListener]
    public function placed(OrderPlacedEvent $event): void
    {
        $this->tell($event->order->getId());
    }

    #[AsEventListener]
    public function paid(OrderPaidEvent $event): void
    {
        $this->tell($event->order->getId());
    }

    #[AsEventListener]
    public function cancelled(OrderCancelledEvent $event): void
    {
        $this->tell($event->order->getId());
    }

    /**
     * A second refund of a part leaves the state as it was.
     */
    #[AsEventListener]
    public function refunded(OrderRefundedEvent $event): void
    {
        $this->handovers->tellAgain($event->order->getId());
        $this->tell($event->order->getId());
    }

    #[AsEventListener]
    public function addressChanged(OrderAddressChangedEvent $event): void
    {
        $this->handovers->tellAgain($event->order->getId());
        $this->tell($event->order->getId());
    }

    public function tell(string $orderId): void
    {
        if ($this->systems->names() !== []) {
            $this->bus->dispatch(new TellOtherSystems($orderId));
        }
    }
}
