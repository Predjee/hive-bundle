<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A product went to the trash with its variants; `name` is what it was called. Dispatched synchronously, in the
 * transaction that removes it.
 *
 * @api
 */
final readonly class ProductRemovedEvent
{
    public function __construct(
        public string $productId,
        public string $name,
    ) {
    }
}
