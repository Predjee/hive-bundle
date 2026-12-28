<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Goods;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Warehouse\Domain\Model\GoodsMove;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Model\PlacedGoods;
use Yiggle\Hive\Warehouse\Domain\MoveKind;
use Yiggle\Hive\Warehouse\Domain\Repository\GoodsRepositoryInterface;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;

/**
 * Takes what goes out off the places order picking names first. What was never put on a shelf is not missed.
 *
 * @internal
 */
final readonly class SentGoods
{
    public function __construct(
        private GoodsRepositoryInterface $goods,
        private PlaceRepositoryInterface $places,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, int> $units by item
     */
    public function left(string $orderId, string $reference, array $units): void
    {
        $itemIds = array_map(strval(...), array_keys($units));
        $places = array_map(static fn (PlacedGoods $placed): Place => $placed->getPlace(), $this->goods->of($itemIds));
        $this->goods->exclusively($places, function () use ($itemIds, $units, $orderId, $reference): void {
            foreach ($this->goods->of($itemIds) as $placed) {
                $itemId = $placed->getItemId();
                $going = $this->goods->take($placed->getPlace(), $itemId, $units[$itemId]);
                if ($going > 0) {
                    $units[$itemId] -= $going;
                    $this->goods->log(new GoodsMove(MoveKind::Sent, $itemId, $going, $placed->getPlace()->getCode())->by(null, $this->clock->now())->forOrder($orderId, $reference));
                }
            }
        });
    }

    /**
     * Back to where they were, when that place is still there.
     *
     * @param array<string, int> $units by item
     */
    public function cameBack(string $orderId, string $reference, array $units): void
    {
        $sent = $this->goods->sentFor($orderId);
        $places = [];
        foreach ($sent as $move) {
            $places[(string) $move->getFrom()] ??= $this->places->withCode((string) $move->getFrom());
        }
        $places = array_filter($places);
        $this->goods->exclusively(array_values($places), function () use ($sent, $places, $units, $orderId, $reference): void {
            foreach ($sent as $move) {
                $itemId = $move->getItemId();
                $back = min($units[$itemId] ?? 0, $move->getUnits());
                $place = $places[(string) $move->getFrom()] ?? null;
                if ($back > 0 && $place !== null) {
                    $units[$itemId] -= $back;
                    $this->goods->change($place, $itemId, $back);
                    $this->goods->log(new GoodsMove(MoveKind::Returned, $itemId, $back, to: $place->getCode())->by(null, $this->clock->now())->forOrder($orderId, $reference));
                }
            }
        });
    }
}
