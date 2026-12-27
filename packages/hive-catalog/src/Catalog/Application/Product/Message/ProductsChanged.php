<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * Products were saved or removed, or something visitors find them by changed. What follows from it (their search documents, what they refer to) is handled in
 * the background; route it to the worker.
 *
 * @api
 */
final readonly class ProductsChanged implements QueuedMessageInterface
{
    /**
     * @param list<string> $productIds
     */
    public function __construct(
        public array $productIds,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.search_index';
    }
}
