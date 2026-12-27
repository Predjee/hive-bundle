<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;

/**
 * Who bought a gift card gets its code by mail once the order is paid. When all their money goes back, the card stops.
 *
 * @internal
 */
final readonly class SoldGiftCards
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private GiftCardLines $lines,
        private MessageBusInterface $bus,
    ) {
    }

    #[AsEventListener]
    public function paid(OrderPaidEvent $event): void
    {
        if ($this->lines->of($event->order) !== []) {
            $this->bus->dispatch(new IssueGiftCards($event->order->getSubmission()->getUuid()));
        }
    }

    #[AsEventListener]
    public function refunded(OrderRefundedEvent $event): void
    {
        $sold = $event->order->getState() === OrderState::Refunded ? $this->cards->soldWith($event->order->getSubmission()->getUuid()) : [];
        array_walk($sold, static fn (GiftCard $card) => $card->block(true));
        $sold === [] || $this->cards->save(...$sold);
    }
}
