<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ticket\Application\TicketMaker;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * All the money back is no entry. After a part of it somebody at the desk blocks the ticket it was for.
 *
 * @internal
 */
#[AsEventListener]
final readonly class TicketsFollowRefund
{
    public function __construct(
        private TicketMaker $maker,
        private TicketRepositoryInterface $tickets,
    ) {
    }

    public function __invoke(OrderRefundedEvent $event): void
    {
        if ($event->order->getState() === OrderState::Refunded) {
            $this->maker->cancel($event->order->getSubmission());
            $this->tickets->flush();
        }
    }
}
