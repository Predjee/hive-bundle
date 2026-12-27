<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * Sells what is in the catalogue through orders.
 *
 * @internal
 */
final class ShopSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'shop';
    }

    #[\Override]
    public static function place(): int
    {
        return 50;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['shop'];
    }

    #[\Override]
    public function needs(): array
    {
        return [CatalogSlice::key(), CommerceSlice::key()];
    }
}
