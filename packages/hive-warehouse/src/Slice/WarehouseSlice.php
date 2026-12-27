<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * What lies where, and what happened to it. Order picking follows it and the shop takes goods off it when they are there.
 *
 * @internal
 */
final class WarehouseSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'warehouse';
    }

    #[\Override]
    public static function place(): int
    {
        return 65;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['warehouse'];
    }

    #[\Override]
    public function needs(): array
    {
        return [CatalogSlice::key()];
    }
}
