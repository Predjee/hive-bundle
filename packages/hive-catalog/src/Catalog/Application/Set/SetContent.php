<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * One part of a set, as it is shown.
 *
 * @api
 */
final readonly class SetContent
{
    /**
     * @param ProductView $shown the variant, else the product
     */
    public function __construct(
        public int $units,
        public ProductView $product,
        public ProductView $shown,
    ) {
    }

    public function name(): string
    {
        return implode(' · ', array_filter([$this->product->name(), $this->shown->isVariant() ? $this->shown->variantLabel() : '']));
    }

    public function text(): string
    {
        return $this->units > 1 ? $this->units . ' × ' . $this->name() : $this->name();
    }
}
