<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Event;

/**
 * A product type, property or tab was removed, under its resource key; `name` is what it was called.
 *
 * @internal
 */
final readonly class CatalogSetupRemoved
{
    public function __construct(
        public string $resourceKey,
        public string $id,
        public string $name,
    ) {
    }
}
