<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Goods;

/**
 * @internal
 */
final readonly class NobodySells implements WaitingUnitsInterface
{
    #[\Override]
    public function of(array $itemIds): array
    {
        return [];
    }
}
