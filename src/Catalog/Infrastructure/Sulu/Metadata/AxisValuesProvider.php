<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

/**
 * The properties variants can vary in: choices and yes-or-no properties.
 *
 * @internal
 */
final readonly class AxisValuesProvider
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
        return $this->properties->axisValues();
    }
}
