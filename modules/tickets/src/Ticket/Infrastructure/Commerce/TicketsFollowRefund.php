<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Places\TicketPlaces;
use Yiggle\Hive\Ticket\Application\TicketMaker;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * No money, no entry. A part of an order blocks the tickets of which nothing is paid any more. Which of three equal ones it was for, somebody at the desk
 * has to say.
 *
 * After the units of the refund itself are given back, and before the mail about it.
 *
 * @internal
 */
#[AsEventListener(priority: -5)]
final readonly class TicketsFollowRefund
{
    public function __construct(
        private TicketMaker $maker,
        private TicketRepositoryInterface $tickets,
        private TicketLines $lines,
        private TicketPlaces $places,
        private SiteClock $clock,
    ) {
    }

    public function __invoke(OrderRefundedEvent $event): void
    {
        $submission = $event->order->getSubmission();
        $tickets = $this->tickets->ofSubmission($submission->getUuid());
        if ($event->order->getState() === OrderState::Refunded) {
            $this->maker->cancel($submission);
        } else {
            foreach ($this->lines->givenBack($event->order, array_values(array_filter($tickets, self::isValid(...)))) as $ticket) {
                $ticket->moveTo(TicketState::Blocked, $this->clock->now());
            }
        }
        $this->tickets->flush();
        if ($event->refund->releasesPlaces()) {
            $this->places->keepOnly($submission, array_values(array_filter($tickets, self::isValid(...))));
        }
    }

    private static function isValid(Ticket $ticket): bool
    {
        return $ticket->getState() === TicketState::Valid;
    }
}
