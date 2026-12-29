<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundFailedEvent;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ticket\Application\Message\TellTicketHolders;
use Yiggle\Hive\Ticket\Application\News\NewsTeller;
use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\MoneyBack;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * After it was called off: money that still comes in, and a payment provider that takes days over a refund, of which the last word counts.
 *
 * @internal
 */
final readonly class MoneyArrives
{
    public function __construct(
        private NewsRepositoryInterface $news,
        private TicketRepositoryInterface $tickets,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * A transfer that arrives after it was called off goes back too.
     */
    #[AsEventListener]
    public function paid(OrderPaidEvent $event): void
    {
        $submission = $event->order->getSubmission()->getUuid();
        foreach ($this->tickets->ofSubmission($submission) as $ticket) {
            $news = $ticket->getCalledOffBy();
            $receiver = $news === null ? null : $this->news->receiver($news->getId(), $submission);
            if ($receiver?->getMoney() === MoneyBack::Nothing) {
                $this->news->change($receiver, static fn (NewsReceiver $receiver) => $receiver->lookAgain());
                $this->bus->dispatch(new TellTicketHolders($receiver->getNews()->getId(), $submission));
            }
        }
    }

    #[AsEventListener]
    public function done(OrderRefundedEvent $event): void
    {
        $this->follow($event->refund, MoneyBack::Done);
    }

    #[AsEventListener]
    public function failed(OrderRefundFailedEvent $event): void
    {
        $this->follow($event->refund, MoneyBack::Failed);
    }

    private function follow(RefundInterface $refund, MoneyBack $money): void
    {
        $key = $refund->getIdempotencyKey();
        $receiver = str_starts_with($key, NewsTeller::REFUND) ? $this->news->receiverById(substr($key, \strlen(NewsTeller::REFUND), 36)) : null;
        if ($receiver?->getMoney() === MoneyBack::OnItsWay) {
            $this->news->change($receiver, static fn (NewsReceiver $receiver) => $receiver->giveBack($money, $refund->getAmountMinor()));
        }
    }
}
