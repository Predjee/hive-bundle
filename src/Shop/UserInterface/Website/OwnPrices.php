<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Website\Offer;
use Yiggle\Hive\Shop\Application\Website\Offers;
use Yiggle\Hive\Shop\Domain\AgreedPrices;
use Yiggle\Hive\Shop\Domain\ItemPrice;

/**
 * The prices this visitor pays, of those that are another than everybody's.
 *
 * @internal
 */
final readonly class OwnPrices
{
    public function __construct(
        private ProductViewsInterface $products,
        private Offers $offers,
        private Agreements $agreements,
        private PriceMarkup $markup,
    ) {
    }

    /**
     * @param list<PriceQuestion> $questions
     *
     * @return array<string, string> markup by the key of the question
     */
    public function of(array $questions, string $locale): array
    {
        $productIds = array_values(array_unique(array_map(static fn (PriceQuestion $question): string => $question->productId, $questions)));
        $products = $this->products->ofProducts($productIds, $locale);
        $agreed = $this->agreements->forVisitor($productIds);
        $answers = [];
        foreach ($questions as $question) {
            $product = $products[$question->productId] ?? null;
            $answers[$question->key()] = $product?->isShown() === true ? $this->answer($question, $product, $agreed) : null;
        }

        return array_filter($answers);
    }

    private function answer(PriceQuestion $question, ProductView $product, AgreedPrices $agreed): ?string
    {
        $variant = $question->variantId === null ? null : array_find($product->shownVariants(), static fn (ProductView $one): bool => $one->identity->variantId === $question->variantId);
        $own = $this->offers->of($product, $variant, $agreed);
        $everybody = $this->offers->of($product, $variant);

        return $own === null || $everybody === null || self::amounts($own) === self::amounts($everybody) ? null : $this->markup->of($own, $product, $variant, $question->page, true);
    }

    /**
     * @return array<int, int>
     */
    private static function amounts(Offer $offer): array
    {
        return new ItemPrice($offer->price, $offer->steps)->amounts();
    }
}
