<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A category was made; `locale` is the language it was named in. Dispatched synchronously, in the transaction that
 * saves it.
 *
 * @api
 */
final readonly class CategoryCreatedEvent
{
    public function __construct(
        public string $categoryId,
        public ?string $locale,
    ) {
    }
}
