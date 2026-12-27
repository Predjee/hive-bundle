<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * A product offered with what is in the cart.
 *
 * @api
 */
final readonly class CartOffer
{
    /**
     * @param string|null $itemId what to add at once; null when the visitor chooses a variant first
     */
    public function __construct(
        public ProductView $product,
        public ?string $itemId,
    ) {
    }
}
