<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\Message\AdjustStockMessage;
use Yiggle\Hive\Catalog\Application\Stock\StockWriter;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class AdjustStockMessageHandler
{
    public function __construct(
        private StockWriter $writer,
    ) {
    }

    public function __invoke(AdjustStockMessage $message): int
    {
        return $this->writer->adjust($message->itemId, $message->delta);
    }
}
