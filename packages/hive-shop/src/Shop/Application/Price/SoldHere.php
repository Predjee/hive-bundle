<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Connection\SoldHereInterface;
use Yiggle\Hive\Shop\Domain\PriceHistory;

/**
 * A product is sold here once it or one of its variants has a price.
 *
 * @internal
 */
final readonly class SoldHere implements SoldHereInterface
{
    public function __construct(
        private Prices $prices,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function among(array $productIds): array
    {
        $now = $this->clock->now();
        $priced = array_filter($this->prices->histories($productIds), static fn (PriceHistory $history): bool => array_any($history->itemIds(), static fn (string $itemId): bool => $history->own($itemId, $now) !== null));

        return array_map(strval(...), array_keys($priced));
    }
}
