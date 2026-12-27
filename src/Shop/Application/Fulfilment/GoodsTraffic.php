<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Event\GoodsMovedEvent;

/**
 * Tells which goods go out of the door.
 *
 * @internal
 */
final readonly class GoodsTraffic
{
    public function __construct(
        private EventDispatcherInterface $events,
        private OrderedGoods $goods,
        private SetPartsInterface $sets,
    ) {
    }

    /**
     * @param array<int, int> $units by the id of the line
     */
    public function moved(OrderInterface $order, array $units, bool $cameBack = false): void
    {
        $byItem = [];
        foreach ($this->goods->linesOf($order) as $line) {
            $itemId = new GoodsLeft($line, 1)->itemId();
            $going = $units[(int) $line->getId()] ?? 0;
            if ($itemId !== null && $going > 0) {
                $byItem[$itemId] = ($byItem[$itemId] ?? 0) + $going;
            }
        }
        if ($byItem !== []) {
            $this->events->dispatch(new GoodsMovedEvent($order, $this->sets->withParts($byItem), $cameBack));
        }
    }
}
