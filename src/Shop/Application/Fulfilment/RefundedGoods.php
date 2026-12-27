<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * Part of an order went out and the rest is paid back: nothing is left to do, so the order is done. The customer heard about both already.
 *
 * @internal
 */
final readonly class RefundedGoods
{
    public function __construct(
        private Parcels $parcels,
        private FulfilmentRepositoryInterface $fulfilments,
    ) {
    }

    #[AsEventListener]
    public function __invoke(OrderRefundedEvent $event): void
    {
        $fulfilment = $this->fulfilments->ofSubmission($event->order->getSubmission()->getUuid());
        $parcels = $this->parcels->of($event->order);
        $last = array_last($parcels);
        if ($last === null || $fulfilment?->mayMoveTo(FulfilmentState::Sent) !== true || $this->parcels->left($event->order) !== []) {
            return;
        }
        $fulfilment->moveTo(FulfilmentState::Sent, $last->getSentAt(), $last->getTrackingUrl());
        $this->fulfilments->save($fulfilment);
    }
}
