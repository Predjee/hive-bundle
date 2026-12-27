<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Picking;

use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;

/**
 * Sends who picks to where the goods really are. For what was never put away it is the place somebody filled in with the
 * product before there was a warehouse.
 *
 * @internal
 */
final readonly class WarehousePlaces implements ShelfPlacesInterface
{
    public function __construct(
        private ShelfPlacesInterface $filledIn,
        private GoodsRepositoryInterface $goods,
    ) {
    }

    #[\Override]
    public function of(array $itemIds): array
    {
        $places = [];
        foreach ($this->goods->of($itemIds) as $placed) {
            $places[$placed->getItemId()] ??= $placed->getPlace()->getCode();
        }

        $unknown = array_values(array_diff($itemIds, array_keys($places)));

        return $unknown === [] ? $places : $places + $this->filledIn->of($unknown);
    }
}
