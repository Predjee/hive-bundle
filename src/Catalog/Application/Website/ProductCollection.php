<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * Products that belong together: those of a category with what is below it, or of a product type.
 *
 * @api
 */
final readonly class ProductCollection
{
    /**
     * @param string $key  what to store, stays the same when the name changes
     * @param string $name in the language asked for, a category with the names above it
     */
    public function __construct(
        public string $key,
        public ProductCollectionKind $kind,
        public string $name,
    ) {
    }
}
