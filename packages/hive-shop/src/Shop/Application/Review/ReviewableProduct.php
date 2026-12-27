<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Domain\Model\Review;

/**
 * A product somebody ordered, with what they said about it.
 *
 * @internal
 */
final readonly class ReviewableProduct
{
    public function __construct(
        public ProductView $product,
        public ?Review $review,
    ) {
    }
}
