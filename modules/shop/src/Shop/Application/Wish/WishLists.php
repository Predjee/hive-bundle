<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Wish;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shop\Application\Cart\ItemTerms;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;
use Yiggle\Hive\Shop\Domain\Model\Wish;
use Yiggle\Hive\Shop\Domain\Repository\WishRepositoryInterface;

/**
 * @internal
 */
final readonly class WishLists implements WishListsInterface
{
    public const int MAX = 100;

    public function __construct(
        private WishRepositoryInterface $wishes,
        private ProductViewsInterface $products,
        private SellableItems $items,
        private ItemTerms $terms,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function ofBuyer(array $ids, string $locale): array
    {
        return $this->of(array_map(Wish::ofBuyer(...), $ids), $locale);
    }

    /**
     * @param list<string> $owners
     *
     * @return list<WishedProduct>
     */
    public function of(array $owners, string $locale): array
    {
        $wishes = $this->wishes->of($owners);
        $products = $this->products->ofProducts(array_values(array_unique(array_map(static fn (Wish $wish): string => $wish->getProductId(), $wishes))), $locale);
        $products = array_filter($products, static fn (ProductView $product): bool => $product->isShown());
        $items = $this->items->all(array_combine(array_map(self::orderedAs(...), $wishes), array_map(static fn (Wish $wish): string => $wish->getProductId(), $wishes)), $locale);
        $terms = $this->terms->of(array_values($items));

        return array_values(array_filter(array_map(static function (Wish $wish) use ($products, $items, $terms): ?WishedProduct {
            $product = $products[$wish->getProductId()] ?? null;

            return $product === null ? null : new WishedProduct($wish->getId(), $product, self::shown($product, $wish->getItemId()), $items[self::orderedAs($wish)] ?? null, ($terms[self::orderedAs($wish)] ?? null)?->question !== null);
        }, $wishes)));
    }

    private static function orderedAs(Wish $wish): string
    {
        return $wish->getItemId() === '' ? $wish->getProductId() : $wish->getItemId();
    }

    /**
     * The name of what was added; null when the website does not show it or the list is full.
     */
    public function add(string $owner, string $productId, string $itemId, string $locale): ?string
    {
        $product = $this->products->ofProducts([$productId], $locale)[$productId] ?? null;
        $itemId = $itemId === $productId ? '' : $itemId;
        $shown = $product?->isShown() === true ? self::shown($product, $itemId) : null;
        if ($product === null || $shown === null || \count($this->wishes->of([$owner])) >= self::MAX) {
            return null;
        }
        $this->wishes->add(new Wish($owner, $productId, $itemId, $this->clock->now()));

        return $product->name();
    }

    /**
     * A variant that is gone leaves its product on the list.
     */
    private static function shown(ProductView $product, string $itemId): ProductView
    {
        return array_find($product->shownVariants(), static fn (ProductView $variant): bool => $variant->identity->variantId === $itemId) ?? $product;
    }
}
