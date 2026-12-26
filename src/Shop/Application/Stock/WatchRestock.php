<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Yiggle\Hive\Catalog\Domain\Event\StockChangedEvent;
use Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;

/**
 * An item that had nothing left can be ordered again.
 *
 * @internal
 */
final readonly class WatchRestock
{
    /**
     * The stock is written after this, and an editor may correct a mistake.
     */
    private const int DELAY = 60_000;

    public function __construct(
        private StockAlertRepositoryInterface $alerts,
        private MessageBusInterface $bus,
    ) {
    }

    #[AsEventListener]
    public function changed(StockChangedEvent $event): void
    {
        if ($event->previous === 0 && $event->onHand !== 0 && $this->alerts->has($event->itemId)) {
            $this->bus->dispatch(new TellBackInStock($event->productId, $event->itemId), [new DelayStamp(self::DELAY)]);
        }
    }
}
