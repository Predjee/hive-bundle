<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Shop;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Shop\Domain\Event\GoodsMovedEvent;
use Yiggle\Hive\Warehouse\Application\Goods\SentGoods;

/**
 * @internal
 */
#[AsEventListener]
final readonly class OrdersOfTheShop
{
    public function __construct(
        private SentGoods $goods,
    ) {
    }

    public function __invoke(GoodsMovedEvent $event): void
    {
        $reference = $event->order->getSubmission()->getReference();
        $event->cameBack ? $this->goods->cameBack($event->order->getId(), $reference, $event->units) : $this->goods->left($event->order->getId(), $reference, $event->units);
    }
}
