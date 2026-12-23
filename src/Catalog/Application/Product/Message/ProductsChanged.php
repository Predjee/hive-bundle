<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product\Message;

/**
 * Products were saved or removed. What follows from it (their search documents, what they refer to) is handled in
 * the background; route it to the worker.
 *
 * @internal
 */
final readonly class ProductsChanged
{
    /**
     * @param list<string> $productIds
     */
    public function __construct(
        public array $productIds,
    ) {
    }
}
