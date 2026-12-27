<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderCancelledEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCancelledEvent;

/**
 * A cancelled registration owes nothing, so its unpaid order is cancelled with it; an order that received money keeps
 * it until the editor refunds it.
 *
 * @internal
 */
#[AsEventListener(event: SubmissionCancelledEvent::class)]
final readonly class CancelUnpaidOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderStoreInterface $store,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SubmissionCancelledEvent $event): void
    {
        $order = $this->orders->findBySubmission($event->submission);
        if ($order === null) {
            return;
        }
        $cancelled = $this->store->exclusively(Order::of($order), fn (Order $locked): bool => $locked->cancelUnpaid($this->clock->now()));
        if ($cancelled) {
            $this->events->dispatch(new OrderCancelledEvent($order));
        }
    }
}
