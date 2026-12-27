<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Review;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Domain\Model\Review;

/**
 * Reviews in the list and on their own, with the name of the product.
 *
 * @internal
 */
final readonly class ReviewRows
{
    private const string KEY = 'yiggle_hive.shop.review.';

    private const int EXCERPT = 90;

    private const array TONES = [
        'waiting' => 'warning',
        'shown' => 'success',
        'hidden' => 'neutral',
    ];

    public function __construct(
        private ProductViewsInterface $products,
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param list<Review> $reviews
     *
     * @return list<array{id: string, label: string, sub: string, badges: list<array{tone: string, text: string}>}>
     */
    public function all(array $reviews, string $locale): array
    {
        $products = $this->products->ofProducts(array_values(array_unique(array_map(static fn (Review $review): string => $review->getProductId(), $reviews))), $locale);

        return array_map(fn (Review $review): array => [
            'id' => $review->getId(),
            'label' => self::stars($review) . ' ' . (isset($products[$review->getProductId()]) ? $products[$review->getProductId()]->name() : $this->trans('gone', $locale)),
            'sub' => Joined::with(' · ', [$this->who($review, $locale), $this->day($review, $locale), mb_strimwidth((string) preg_replace('/\s+/', ' ', (string) $review->getText()), 0, self::EXCERPT, '…')]),
            'badges' => [[
                'tone' => self::TONES[$review->getState()->value],
                'text' => $this->trans('state.' . $review->getState()->value, $locale),
            ]],
        ], $reviews);
    }

    /**
     * @return array<string, string>
     */
    public function one(Review $review, string $locale): array
    {
        return [
            'id' => $review->getId(),
            'title' => $this->all([$review], $locale)[0]['label'],
            'review' => Joined::with("\n\n", [self::stars($review), $review->getText(), '– ' . $this->who($review, $locale) . ', ' . $this->day($review, $locale)]),
            'state' => $review->getState()->value,
            'answer' => (string) $review->getAnswer(),
        ];
    }

    private static function stars(Review $review): string
    {
        return str_repeat('★', $review->getStars()) . str_repeat('☆', Review::MOST_STARS - $review->getStars());
    }

    private function who(Review $review, string $locale): string
    {
        return $review->getAuthor()->name ?? $this->trans('nameless', $locale);
    }

    private function day(Review $review, string $locale): string
    {
        return SiteClock::dayText($this->clock->dayOf($review->getWrittenAt()), $locale, \IntlDateFormatter::MEDIUM);
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans(self::KEY . $key, [], 'admin', $locale);
    }
}
