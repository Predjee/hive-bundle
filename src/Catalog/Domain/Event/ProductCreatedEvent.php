<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A product was made, in the admin or as a copy; `locale` is the language it was made in. Dispatched synchronously, in
 * the transaction that saves it.
 *
 * @api
 */
final readonly class ProductCreatedEvent
{
    public function __construct(
        public string $productId,
        public ?string $locale,
    ) {
    }
}
