<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductSectionInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Rating;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;

/**
 * The stars on cards and at the top of a product's page, and its reviews at the end of it.
 *
 * @internal
 */
#[AsTaggedItem(priority: 20)]
final readonly class ProductReviews implements ProductDisplayInterface, ProductSectionInterface
{
    private const int SHOWN = 100;

    public function __construct(
        private ReviewRepositoryInterface $reviews,
        private Environment $twig,
        #[Autowire(param: 'yiggle_hive.shop.reviews')]
        private bool $isOffered = true,
    ) {
    }

    #[\Override]
    public function cards(array $products): array
    {
        $ratings = $this->isOffered ? $this->reviews->ratings(array_map(static fn (ProductView $product): string => $product->id(), $products)) : [];

        return array_map(fn (Rating $rating): string => $this->stars($rating, $products[0]->locale, false), $ratings);
    }

    #[\Override]
    public function page(ProductView $product, ?ProductView $variant): string
    {
        $rating = $this->rating($product);

        return $rating === null ? '' : $this->stars($rating, $product->locale, true);
    }

    #[\Override]
    public function section(ProductView $product): string
    {
        $rating = $this->rating($product);

        return $rating === null ? '' : $this->twig->render('@YiggleHive/shop/_reviews.html.twig', [
            'rating' => $rating,
            'average' => self::average($rating, $product->locale),
            'reviews' => $this->reviews->shownOf($product->id(), self::SHOWN),
            'most' => Review::MOST_STARS,
        ]);
    }

    #[\Override]
    public function facts(ProductView $product): array
    {
        $rating = $this->rating($product);

        return $rating === null ? [] : [
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => round($rating->average, 1),
                'reviewCount' => $rating->count,
                'bestRating' => Review::MOST_STARS,
            ],
        ];
    }

    private function rating(ProductView $product): ?Rating
    {
        return $this->isOffered ? $this->reviews->ratings([$product->id()])[$product->id()] ?? null : null;
    }

    private function stars(Rating $rating, string $locale, bool $onPage): string
    {
        return $this->twig->render('@YiggleHive/shop/_rating.html.twig', [
            'rating' => $rating,
            'average' => self::average($rating, $locale),
            'most' => Review::MOST_STARS,
            'on_page' => $onPage,
        ]);
    }

    private static function average(Rating $rating, string $locale): string
    {
        return (string) \NumberFormatter::create($locale, \NumberFormatter::DECIMAL)?->format(round($rating->average, 1));
    }
}
