<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;

/**
 * What uses a part of the catalogue setup, so a change that would break it is refused.
 *
 * @internal
 */
interface CatalogUsageInterface
{
    public function productTypesUsing(Attribute $attribute): int;

    public function attributesIn(AttributeGroup $group): int;
}
