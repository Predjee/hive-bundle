<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

/**
 * Without an account nobody logs in, so nobody is in a group.
 *
 * @internal
 */
final readonly class NoBuyerGroups implements BuyerGroupsInterface
{
    #[\Override]
    public function names(): array
    {
        return [];
    }

    #[\Override]
    public function ofVisitor(): array
    {
        return [];
    }
}
