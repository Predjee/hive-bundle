<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Event;

/**
 * A product type, property or tab was made or changed: `resourceKey` says which (`hive_catalog_product_types`,
 * `hive_catalog_properties`, `hive_catalog_tabs`), `name` is its label in `locale`. Dispatched synchronously, in the
 * transaction that saves it. `changesSearch` says that visitors now search or filter products by it in another way.
 *
 * @api
 */
final readonly class CatalogSetupChangedEvent
{
    public function __construct(
        public string $resourceKey,
        public string $id,
        public string $name,
        public string $locale,
        public bool $created = false,
        public bool $changesSearch = false,
    ) {
    }
}
