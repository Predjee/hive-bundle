<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A product type, property or tab was removed: `resourceKey` says which, `name` is what it was called. Dispatched
 * synchronously, in the transaction that removes it.
 *
 * @api
 */
final readonly class CatalogSetupRemovedEvent
{
    public function __construct(
        public string $resourceKey,
        public string $id,
        public string $name,
    ) {
    }
}
