<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Event;

use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * A product type, property or tab was made or changed, under its resource key.
 *
 * @internal
 */
final readonly class CatalogSetupChanged
{
    public function __construct(
        public string $resourceKey,
        public string $id,
        public Labels $labels,
        public string $locale,
        public bool $created = false,
    ) {
    }
}
