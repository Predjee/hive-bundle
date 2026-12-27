<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A product's details, categories or variants changed; `locale` is the language edited, null for a change in every
 * language. Dispatched synchronously, in the transaction that saves it.
 *
 * @api
 */
final readonly class ProductChangedEvent
{
    public function __construct(
        public string $productId,
        public ?string $locale,
    ) {
    }
}
