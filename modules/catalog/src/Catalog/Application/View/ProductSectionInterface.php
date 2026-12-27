<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A part of its own at the end of a product's page, such as its reviews, and what search engines read of it. The pages are cached for every visitor,
 * so show nothing that belongs to one. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface ProductSectionInterface
{
    /**
     * HTML; empty for nothing.
     */
    public function section(ProductView $product): string;

    /**
     * Fields of the page's schema.org product, such as `aggregateRating`.
     *
     * @return array<string, mixed>
     */
    public function facts(ProductView $product): array;
}
