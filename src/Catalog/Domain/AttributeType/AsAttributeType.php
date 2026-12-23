<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * Registers a property type under its key. Keys are unique; a duplicate fails the container build.
 *
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsAttributeType
{
    public const string TAG = 'yiggle_hive.catalog.attribute_type';

    public function __construct(
        public string $key,
    ) {
    }
}
