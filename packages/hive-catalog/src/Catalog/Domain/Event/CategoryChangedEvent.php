<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A category was renamed, reordered or moved; `locale` is the language edited. Dispatched synchronously, in the
 * transaction that saves it.
 *
 * @api
 */
final readonly class CategoryChangedEvent
{
    public function __construct(
        public string $categoryId,
        public ?string $locale,
    ) {
    }
}
