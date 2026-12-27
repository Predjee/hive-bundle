<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * @internal
 */
interface UniqueValuesInterface
{
    /**
     * Whether another product or variant than `$ownerId` already has this value in this locale, as saved.
     */
    public function takenElsewhere(Attribute $attribute, string $locale, StoredValue $value, string $ownerId): bool;
}
