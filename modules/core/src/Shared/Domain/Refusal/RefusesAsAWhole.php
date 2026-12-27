<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Refusal;

/**
 * For a refusal that blames no field and has nothing to fill in.
 *
 * @internal
 */
trait RefusesAsAWhole
{
    #[\Override]
    public function property(): string
    {
        return '';
    }

    #[\Override]
    public function parameters(): array
    {
        return [];
    }
}
