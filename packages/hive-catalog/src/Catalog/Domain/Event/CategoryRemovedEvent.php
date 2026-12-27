<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A category went to the trash; `name` is what it was called. Dispatched synchronously, in the transaction that
 * removes it.
 *
 * @api
 */
final readonly class CategoryRemovedEvent
{
    public function __construct(
        public string $categoryId,
        public string $name,
    ) {
    }
}
