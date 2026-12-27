<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Shop\Domain\Event\OrderWithdrawnEvent;

/**
 * Who withdraws from a purchase after it went out sends it back.
 *
 * @internal
 */
final readonly class WithdrawnOrders
{
    public function __construct(
        private Returns $returns,
        private ReturnableGoods $goods,
    ) {
    }

    #[AsEventListener]
    public function withdrawn(OrderWithdrawnEvent $event): void
    {
        if ($this->goods->forCustomer($event->order) !== []) {
            $this->returns->announce($event->order, new AnnouncedReturn(null, ReturnOrigin::Withdrawal));
        }
    }
}
