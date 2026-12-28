<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionEmailCorrectedEvent;

/**
 * Who bought a gift card gets its code by mail once the order is paid. A card stops when its money goes back.
 * With a corrected email address the codes go there; one that nobody used yet is a new one, as somebody else may have got the first.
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
        $sold = $this->cards->soldWith($event->order->getSubmission()->getUuid());
        $stops = match (true) {
            $sold === [] => [],
            $event->order->getState() === OrderState::Refunded => $sold,
            default => self::worth($sold, $this->lines->refundedOf($event->order)),
        };
        array_walk($stops, static fn (GiftCard $card) => $card->block(true));
        $stops === [] || $this->cards->save(...$stops);
    }

    /**
     * One card for each amount: those that stopped before, then those nobody used.
     *
     * @param list<GiftCard> $cards
     * @param list<Money> $amounts
     *
     * @return list<GiftCard>
     */
    private static function worth(array $cards, array $amounts): array
    {
        usort($cards, static fn (GiftCard $one, GiftCard $other): int => [$other->isBlocked(), $one->getUses() !== []] <=> [$one->isBlocked(), $other->getUses() !== []]);
        $found = [];
        foreach ($amounts as $amount) {
            $at = array_find_key($cards, static fn (GiftCard $card): bool => $card->getAmount()->minor === $amount->minor);
            if ($at !== null) {
                $found[] = $cards[$at];
                unset($cards[$at]);
            }
        }

        return $found;
    }

    #[AsEventListener]
    public function emailCorrected(SubmissionEmailCorrectedEvent $event): void
    {
        $uuid = $event->submission->getUuid();
        $sold = array_values(array_filter($this->cards->soldWith($uuid), static fn (GiftCard $card): bool => ! $card->isBlocked()));
        if ($sold === []) {
            return;
        }
        foreach ($sold as $card) {
            $card->belongsTo(mb_strtolower($event->email));
            $card->getUses() !== [] || $card->drawNewCode();
        }
        $this->cards->save(...$sold);
        $this->bus->dispatch(new IssueGiftCards($uuid));
    }
}
