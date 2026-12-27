<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Joined;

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
        return Joined::with(' · ', [$this->product->name(), $this->shown->isVariant() ? $this->shown->variantLabel() : '']);
    }

    public function text(): string
    {
        return $this->units > 1 ? $this->units . ' × ' . $this->name() : $this->name();
    }
}
