<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

/**
 * Every property as "Tab › Property", by code, for BulkFields::property().
 *
 * @internal
 */
final readonly class PropertyCodeValuesProvider
{
    public function __construct(
        private PropertyValuesProvider $properties,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        return $this->properties->codeValues();
    }
}
