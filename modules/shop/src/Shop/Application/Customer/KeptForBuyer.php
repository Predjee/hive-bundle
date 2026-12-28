<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Shop\Domain\GiftCardCode;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;
use Yiggle\Hive\Shop\Domain\Model\Wish;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\WishRepositoryInterface;

/**
 * @internal
 */
final readonly class KeptForBuyer implements KeptForBuyerInterface
{
    /**
     * Days that an unanswered *Mail me when it is back* and the wish list of a browser are kept.
     */
    public const int DAYS = 180;

    public function __construct(
        private WishRepositoryInterface $wishes,
        private StockAlertRepositoryInterface $alerts,
        private ReviewRepositoryInterface $reviews,
        private GiftCardRepositoryInterface $giftCards,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function export(array $ids, array $emails): array
    {
        return [
            'wishes' => array_map(static fn (Wish $wish): array => [
                'product' => $wish->getProductId(),
                'addedAt' => $wish->getAddedAt()->format(\DATE_ATOM),
            ], $this->wishes->of(self::owners($ids))),
            'stockAlerts' => array_map(static fn (StockAlert $alert): array => [
                'product' => $alert->getProductId(),
                'email' => $alert->getEmail(),
                'askedAt' => $alert->getAskedAt()->format(\DATE_ATOM),
            ], $this->alerts->ofAddresses(array_map(mb_strtolower(...), $emails))),
            'reviews' => array_map(static fn (Review $review): array => [
                'product' => $review->getProductId(),
                'stars' => (string) $review->getStars(),
                'name' => (string) $review->getAuthor()->name,
                'text' => (string) $review->getText(),
                'writtenAt' => $review->getWrittenAt()->format(\DATE_ATOM),
            ], $this->reviews->ofAddresses(array_map(mb_strtolower(...), $emails))),
            'giftCards' => array_map(static fn (GiftCard $card): array => [
                'endingIn' => GiftCardCode::ending($card->getCode()),
                'email' => (string) $card->getEmail(),
                'madeAt' => $card->getMadeAt()->format(\DATE_ATOM),
            ], $this->giftCards->ofEmails($emails)),
        ];
    }

    #[\Override]
    public function erase(array $ids, array $emails): void
    {
        $this->wishes->removeOf(self::owners($ids));
        foreach ($this->alerts->ofAddresses(array_map(mb_strtolower(...), $emails)) as $alert) {
            $this->alerts->remove($alert);
        }
        foreach ($this->reviews->ofAddresses(array_map(mb_strtolower(...), $emails)) as $review) {
            $review->forgetWho();
        }
        foreach ($this->giftCards->ofEmails($emails) as $card) {
            $card->belongsTo(null);
        }
        $this->reviews->flush();
    }

    public function forgetOld(): void
    {
        $moment = $this->clock->now()->modify(\sprintf('-%d days', self::DAYS));
        $this->wishes->removeForgottenBefore($moment);
        $this->alerts->removeAskedBefore($moment);
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private static function owners(array $ids): array
    {
        return array_map(Wish::ofBuyer(...), $ids);
    }
}
