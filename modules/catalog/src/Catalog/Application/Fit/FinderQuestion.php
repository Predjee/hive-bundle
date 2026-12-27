<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;

/**
 * A property visitors answer, and how its values are kept.
 *
 * @internal
 */
final readonly class FinderQuestion
{
    /**
     * @param bool $spans whether a value is every number from one to another, such as the years a car was made
     */
    public function __construct(
        public string $attributeId,
        public StorageKind $kept,
        public bool $spans = false,
    ) {
    }
}
