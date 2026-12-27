<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What an item costs somebody: one unit, and less per unit for who orders more.
 *
 * @internal
 */
final readonly class ItemPrice
{
    /**
     * @param list<PriceStep> $steps from few units to many, each cheaper than the one before
     */
    public function __construct(
        public Money $one,
        public array $steps = [],
    ) {
    }

    /**
     * @return array<int, int> cents by the number of units they start at
     */
    public function amounts(): array
    {
        return [
            1 => $this->one->minor,
        ] + array_column(array_map(static fn (PriceStep $step): array => [$step->from, $step->price->minor], $this->steps), 1, 0);
    }
}
