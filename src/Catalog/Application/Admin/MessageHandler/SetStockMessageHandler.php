<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\Message\SetStockMessage;
use Yiggle\Hive\Catalog\Application\Stock\StockWriter;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class SetStockMessageHandler
{
    public function __construct(
        private StockWriter $writer,
    ) {
    }

    public function __invoke(SetStockMessage $message): void
    {
        $this->writer->set($message->itemId, $message->onHand);
    }
}
