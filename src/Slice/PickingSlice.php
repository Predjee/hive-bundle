<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * Getting the goods of several orders off the shelves at once.
 *
 * @internal
 */
final class PickingSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'picking';
    }

    #[\Override]
    public static function place(): int
    {
        return 60;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['picking'];
    }

    #[\Override]
    public function needs(): array
    {
        return [ShopSlice::key()];
    }
}
