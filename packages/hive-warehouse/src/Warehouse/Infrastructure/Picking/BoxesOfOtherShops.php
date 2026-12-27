<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Picking;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Picking\Domain\Event\BoxSentEvent;
use Yiggle\Hive\Warehouse\Application\Goods\SentGoods;

/**
 * Our own shop says itself what goes out, also what was never picked in a round.
 *
 * @internal
 */
#[AsEventListener]
final readonly class BoxesOfOtherShops
{
    private const string OWN_SHOP = 'shop:';

    public function __construct(
        private SentGoods $goods,
    ) {
    }

    public function __invoke(BoxSentEvent $event): void
    {
        if (! str_starts_with($event->orderId, self::OWN_SHOP)) {
            $this->goods->left($event->orderId, $event->reference, $event->units);
        }
    }
}
