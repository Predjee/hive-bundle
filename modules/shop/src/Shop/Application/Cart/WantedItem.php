<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shop\Domain\OwnTexts;

/**
 * What somebody puts in the cart.
 *
 * @internal
 */
final readonly class WantedItem
{
    public function __construct(
        public string $productId,
        public string $itemId,
        public int $units = 1,
        public OwnTexts $texts = new OwnTexts(),
    ) {
    }
}
