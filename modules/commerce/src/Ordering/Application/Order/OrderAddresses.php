<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderAddressChangedEvent;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;

/**
 * @internal
 */
final readonly class OrderAddresses implements OrderAddressesInterface
{
    public function __construct(
        private OrderStoreInterface $orders,
        private EventDispatcherInterface $events,
        private ?OrderingActivityLogInterface $activity = null,
    ) {
    }

    #[\Override]
    public function correct(OrderInterface $order, DeliveryAddress $address): void
    {
        $changed = $this->orders->exclusively(Order::of($order), static function (Order $locked) use ($address): Order {
            $locked->deliverTo($address);

            return $locked;
        });
        $this->activity?->record(OrderingActivity::addressChanged($changed));
        $this->events->dispatch(new OrderAddressChangedEvent($changed));
    }
}
