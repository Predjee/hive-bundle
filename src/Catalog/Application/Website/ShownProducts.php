<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;

/**
 * The products of a list that the website may show, with what their cards need: as many queries for a page of a hundred as
 * for one of two.
 *
 * @internal
 */
final readonly class ShownProducts
{
    public function __construct(
        private ProductViewsInterface $views,
        private CatalogUrlsInterface $urls,
    ) {
    }

    /**
     * @param list<string> $productIds
     *
     * @return list<ProductView> in that order
     */
    public function of(array $productIds, string $locale): array
    {
        $shown = array_filter($this->views->ofProducts($productIds, $locale), static fn (ProductView $product): bool => $product->isShown());
        $this->urls->prepare(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, array_map(strval(...), array_keys($shown)), $locale);

        return array_values($shown);
    }
}
