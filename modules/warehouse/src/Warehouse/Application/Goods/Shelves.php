<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Goods;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Warehouse\Domain\Model\GoodsMove;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\MoveKind;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\WarehouseRefused;

/**
 * What people do with goods. Every step is on record.
 *
 * @internal
 */
final readonly class Shelves
{
    public function __construct(
        private GoodsRepositoryInterface $goods,
        private CountedStock $stock,
        private ProductDirectoryInterface $products,
        private EditorsInterface $editors,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param bool $isNew false for goods that count in the stock already and only had no place yet
     *
     * @throws WarehouseRefused
     */
    public function putIn(Place $to, string $itemId, int $units, bool $isNew): void
    {
        $this->require($itemId, $units);
        $this->goods->exclusively([$to], function () use ($to, $itemId, $units, $isNew): void {
            $this->goods->change($to, $itemId, $units);
            if ($isNew) {
                $this->stock->change($itemId, $units);
            }
            $this->log(new GoodsMove($isNew ? MoveKind::Received : MoveKind::PutAway, $itemId, $units, to: $to->getCode()));
        });
    }

    /**
     * @throws WarehouseRefused
     */
    public function move(Place $from, Place $to, string $itemId, int $units): void
    {
        $this->require($itemId, $units);
        if ($from->getId() === $to->getId()) {
            throw WarehouseRefused::samePlace();
        }
        $there = $this->goods->exclusively([$from, $to], function () use ($from, $to, $itemId, $units): int {
            $there = $this->goods->unitsAt($from, $itemId);
            if ($there >= $units) {
                $this->goods->change($from, $itemId, -$units);
                $this->goods->change($to, $itemId, $units);
                $this->log(new GoodsMove(MoveKind::Moved, $itemId, $units, $from->getCode(), $to->getCode()));
            }

            return $there;
        });
        if ($there < $units) {
            throw WarehouseRefused::notSoMany($from->getCode(), $there);
        }
    }

    /**
     * What is really there. The difference is a difference in the stock too.
     *
     * @throws WarehouseRefused
     */
    public function count(Place $at, string $itemId, int $units): void
    {
        $this->require($itemId, $units, 0);
        $this->goods->exclusively([$at], function () use ($at, $itemId, $units): void {
            $difference = $units - $this->goods->unitsAt($at, $itemId);
            if ($difference !== 0) {
                $this->goods->change($at, $itemId, $difference);
                $this->stock->change($itemId, $difference);
                $this->log(new GoodsMove(MoveKind::Counted, $itemId, $difference, to: $at->getCode()));
            }
        });
    }

    /**
     * @throws WarehouseRefused
     */
    private function require(string $itemId, int $units, int $least = 1): void
    {
        if ($units < $least || $units > 1_000_000) {
            throw WarehouseRefused::noUnits();
        }
        if ($this->products->productIdOf($itemId) === null) {
            throw WarehouseRefused::noProduct();
        }
    }

    private function log(GoodsMove $move): void
    {
        $this->goods->log($move->by($this->editors->current(), $this->clock->now()));
    }
}
