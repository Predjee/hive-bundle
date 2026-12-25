<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * What another slice or a host shows with the products on the website, such as a price and a button to order. The
 * pages are cached for every visitor, so show nothing that belongs to one. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface ProductDisplayInterface
{
    public const string TAG = 'yiggle_hive.catalog.product_display';

    /**
     * HTML for the cards of a list, asked for all of them at once; a product without any is left out.
     *
     * @param list<ProductView> $products
     *
     * @return array<string, string> by product id
     */
    public function cards(array $products): array;

    /**
     * HTML on the product's page, below its name and availability; empty for nothing.
     *
     * @param ProductView|null $variant the variant the visitor chose
     */
    public function page(ProductView $product, ?ProductView $variant): string;

    /**
     * Fields of the page's schema.org offer for search engines, such as `price` and `priceCurrency`.
     *
     * @param ProductView $shown the product, or the variant the visitor chose
     *
     * @return array<string, mixed>
     */
    public function offer(ProductView $product, ProductView $shown): array;
}
