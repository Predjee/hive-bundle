<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\ProductFeed;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * Adds fields to every item of the product feed, or replaces one of Hive's, such as `google_product_category`. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface ProductFeedFieldsInterface
{
    /**
     * @param ProductView $item what is ordered: a variant, or a product without variants
     *
     * @return array<string, string> by the name Google gives the field, without `g:`; an empty value leaves the field out
     */
    public function fields(ProductView $product, ProductView $item): array;
}
