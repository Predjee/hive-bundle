<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * Somebody waits for an item that got stock. Route it in Messenger.
 *
 * @api
 */
final readonly class TellBackInStock implements QueuedMessageInterface
{
    /**
     * @internal sent when stock changes, and every hour for all items at once
     */
    public function __construct(
        public ?string $productId = null,
        public ?string $itemId = null,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.back_in_stock';
    }
}
