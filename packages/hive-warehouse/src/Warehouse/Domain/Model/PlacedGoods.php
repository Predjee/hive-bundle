<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * So many units of one item on one place.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_warehouse_goods')]
#[ORM\Index(name: 'hive_warehouse_goods_item', columns: ['item_id'])]
final class PlacedGoods
{
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Place::class)]
        #[ORM\JoinColumn(name: 'place_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Place $place,
        #[ORM\Id]
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'units', type: 'integer')]
        private int $units,
    ) {
    }

    public function getPlace(): Place
    {
        return $this->place;
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getUnits(): int
    {
        return $this->units;
    }
}
