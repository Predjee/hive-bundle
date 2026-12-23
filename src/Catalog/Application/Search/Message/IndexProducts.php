<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search\Message;

/**
 * Products changed: their documents in the search index are written again. Route it to the worker.
 *
 * @internal
 */
final readonly class IndexProducts
{
    /**
     * @param list<string> $productIds
     */
    public function __construct(
        public array $productIds,
    ) {
    }
}
