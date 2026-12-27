<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * What uses a part of the catalogue setup, so a change that would break it is refused.
 *
 * @internal
 */
interface CatalogUsageInterface
{
    public function productTypesUsing(Attribute $attribute): int;

    public function attributesIn(AttributeGroup $group): int;

    public function productsOf(ProductType $productType): int;

    /**
     * Products, or their variants, that have a value for the property.
     */
    public function productsWithValuesFor(Attribute $attribute, ?ProductType $productType = null): int;

    /**
     * The products of every type with the property, with a value or without.
     *
     * @return list<string>
     */
    public function productIdsThatCanHave(Attribute $attribute): array;

    public function productsChoosing(AttributeOption $option): int;
}
