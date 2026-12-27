<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

/**
 * Without a shop of its own.
 *
 * @internal
 */
final readonly class NothingSoldHere implements SoldHereInterface
{
    #[\Override]
    public function among(array $productIds): array
    {
        return [];
    }
}
