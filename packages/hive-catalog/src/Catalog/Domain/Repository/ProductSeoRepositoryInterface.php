<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSeo;

/**
 * @internal
 */
interface ProductSeoRepositoryInterface
{
    public function get(Product $product, string $locale): ?ProductSeo;

    /**
     * @return array<string, ProductSeo> by locale
     */
    public function ofProduct(Product $product): array;

    /**
     * What is stored, in one read.
     *
     * @param list<Product> $products
     *
     * @return array<string, ProductSeo> by product id
     */
    public function inLocale(array $products, string $locale): array;

    public function add(ProductSeo $seo): void;

    /**
     * @return list<string> ids of the products kept out of the sitemap in this language: not indexed or hidden
     */
    public function outOfSitemap(string $locale): array;
}
