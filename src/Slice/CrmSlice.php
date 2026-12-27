<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * Who sent what; it shows what they bought when that is there.
 *
 * @internal
 */
final class CrmSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'crm';
    }

    #[\Override]
    public static function place(): int
    {
        return 70;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['crm'];
    }

    #[\Override]
    public function needs(): array
    {
        return [FormsSlice::key()];
    }
}
