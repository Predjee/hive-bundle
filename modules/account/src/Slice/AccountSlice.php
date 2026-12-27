<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * Shows customers what is theirs, so it needs to know who they are.
 *
 * @internal
 */
final class AccountSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'account';
    }

    #[\Override]
    public static function place(): int
    {
        return 80;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['account'];
    }

    #[\Override]
    public function needs(): array
    {
        return [CrmSlice::key()];
    }
}
