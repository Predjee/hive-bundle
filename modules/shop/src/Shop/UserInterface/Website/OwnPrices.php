<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Promotion\Promotions;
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
        private Promotions $promotions,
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
        $names = $this->promotions->namesForVisitor($productIds, $locale);
        $known = $this->promotions->namesForEverybody($productIds, $locale);
        $answers = [];
        foreach ($questions as $question) {
            $product = $products[$question->productId] ?? null;
            $answers[$question->key()] = $product?->isShown() === true ? $this->answer($question, $product, $agreed, $names[$question->productId] ?? [], $known[$question->productId] ?? []) : null;
        }

        return array_filter($answers);
    }

    /**
     * @param list<string> $names the promotions for this visitor
     * @param list<string> $known those for everybody
     */
    private function answer(PriceQuestion $question, ProductView $product, AgreedPrices $agreed, array $names, array $known): ?string
    {
        $variant = $question->variantId === null ? null : array_find($product->shownVariants(), static fn (ProductView $one): bool => $one->identity->variantId === $question->variantId);
        $own = $this->offers->of($product, $variant, $agreed);
        $everybody = $this->offers->of($product, $variant);

        if ($own === null || $everybody === null) {
            return null;
        }
        $isOwnPrice = self::amounts($own) !== self::amounts($everybody);

        return $isOwnPrice || $names !== $known ? $this->markup->of($own, $product, $variant, new PriceLook($question->page, $isOwnPrice, promotions: $names, instead: self::instead($own, $everybody))) : null;
    }

    /**
     * What everybody pays, or paid before a reduction, when this visitor pays less.
     */
    private static function instead(Offer $own, Offer $everybody): ?Money
    {
        $usual = $everybody->before ?? $everybody->price;

        return $usual->minor > $own->price->minor ? $usual : null;
    }

    /**
     * @return array<int, int>
     */
    private static function amounts(Offer $offer): array
    {
        return new ItemPrice($offer->price, $offer->steps)->amounts();
    }
}
