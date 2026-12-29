<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

/**
 * Who may come in, and who did.
 *
 * @internal
 */
final class TicketsSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'tickets';
    }

    #[\Override]
    public static function place(): int
    {
        return 65;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['ticket'];
    }

    #[\Override]
    public function needs(): array
    {
        return [FormsSlice::key()];
    }
}
