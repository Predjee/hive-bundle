<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;

/**
 * @internal
 */
final readonly class LinkedProducts implements LinkedProductsInterface
{
    private const string VARIANT = 'variant:';

    private const string PRODUCT = 'product:';

    public function __construct(
        private ProductViewsInterface $products,
        private ProductDirectoryInterface $directory,
    ) {
    }

    #[\Override]
    public function of(array $links, string $locale, int $limit): array
    {
        $ids = array_values(array_unique(array_filter(array_map($this->productId(...), $links))));
        if ($ids === []) {
            return [];
        }

        return \array_slice(array_filter($this->products->ofProducts($ids, $locale), static fn (ProductView $product): bool => $product->isShown()), 0, $limit, true);
    }

    private function productId(string $link): ?string
    {
        return str_starts_with($link, self::VARIANT)
            ? $this->directory->productIdOf(substr($link, \strlen(self::VARIANT)))
            : (str_starts_with($link, self::PRODUCT) ? substr($link, \strlen(self::PRODUCT)) : $link);
    }
}
