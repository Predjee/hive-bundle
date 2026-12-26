<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * A line of a cart as a promotion counts it.
 *
 * @internal
 */
final readonly class UnitsInCart
{
    /**
     * @param list<string> $collections the keys of the collections the product is in
     */
    public function __construct(
        public string $itemId,
        public string $productId,
        public int $units,
        public Money $price,
        public array $collections = [],
    ) {
    }
}
