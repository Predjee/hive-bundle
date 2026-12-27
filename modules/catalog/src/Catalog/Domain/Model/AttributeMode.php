<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * Where a property's value is set, per product type.
 *
 * @api
 */
enum AttributeMode: string
{
    /**
     * On the product; its variants read it.
     */
    case Shared = 'shared';

    /**
     * On each variant; a product without variants holds it itself.
     */
    case PerVariant = 'per_variant';

    /**
     * On the product as a default that a variant may override.
     */
    case Overridable = 'overridable';

    public function isSetOn(ProductLevel $level): bool
    {
        return match ($this) {
            self::Shared => $level !== ProductLevel::Variant,
            self::PerVariant => $level !== ProductLevel::ProductWithVariants,
            self::Overridable => true,
        };
    }

    public function inherits(): bool
    {
        return $this === self::Overridable;
    }

    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.mode.' . $this->value;
    }
}
