<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Tells search engines what a product costs. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface ProductOfferInterface
{
    /**
     * Fields of the page's schema.org offer for search engines, such as `price` and `priceCurrency`.
     *
     * @param ProductView $shown the product, or the variant the visitor chose
     *
     * @return array<string, mixed>
     */
    public function offer(ProductView $product, ProductView $shown): array;
}
