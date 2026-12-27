<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock;
use Yiggle\Hive\Shop\Application\Stock\StockAlerts;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class TellBackInStockHandler
{
    public function __construct(
        private StockAlerts $alerts,
    ) {
    }

    public function __invoke(TellBackInStock $message): void
    {
        if ($message->productId === null || $message->itemId === null) {
            $this->alerts->tellAll();
        } else {
            $this->alerts->tell($message->productId, $message->itemId);
        }
    }
}
