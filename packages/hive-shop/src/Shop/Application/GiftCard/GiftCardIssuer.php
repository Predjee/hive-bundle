<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Review\Reviewer;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Makes the gift cards of a paid order and mails their codes. Tried again after a failure, it makes no second card and sends only what was not sent.
 *
 * @internal
 */
final readonly class GiftCardIssuer
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private GiftCardMailerInterface $mailer,
        private Reviewer $buyer,
        private FormLocaleInterface $locale,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.gift_card_months')]
        private int $months = 0,
    ) {
    }

    /**
     * @param list<Money> $amounts what each card is worth
     */
    public function issue(OrderInterface $order, array $amounts): void
    {
        $submission = $order->getSubmission();
        $email = $this->buyer->email($submission);
        $cards = $this->cards->soldWith($submission->getUuid());
        if ($cards === [] && $order->getState()->hasRefundableMoney()) {
            $cards = $this->make($submission, $amounts, $email);
        }
        $this->mail($submission, $cards, $email);
    }

    /**
     * @param list<Money> $amounts
     *
     * @return list<GiftCard>
     */
    private function make(SubmissionInterface $submission, array $amounts, ?string $email): array
    {
        $now = $this->clock->now();
        $until = $this->months > 0 ? $now->modify(\sprintf('+%d months', $this->months)) : null;
        $cards = [];
        foreach ($amounts as $amount) {
            $card = new GiftCard($amount, $now, $email === null ? null : mb_strtolower($email), $submission->getUuid());
            $card->describe(null, $until);
            $cards[] = $card;
        }
        $this->cards->save(...$cards);

        return $cards;
    }

    /**
     * @param list<GiftCard> $cards
     */
    private function mail(SubmissionInterface $submission, array $cards, ?string $email): void
    {
        $unsent = array_values(array_filter($cards, static fn (GiftCard $card): bool => ! $card->isMailed() && ! $card->isBlocked()));
        $site = UrlOrigin::of($submission->getReturnUrl());
        if ($unsent === [] || $email === null || $site === null) {
            return;
        }
        $this->mailer->send($email, $unsent, $site, $this->locale->of($submission->getForm()));
        array_walk($unsent, fn (GiftCard $card) => $card->mailed($this->clock->now()));
        $this->cards->save(...$unsent);
    }
}
