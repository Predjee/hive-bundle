<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\WhatIsSoldPass;

/**
 * Products with their properties, variants and categories; it needs nothing but the core.
 *
 * @internal
 */
final class CatalogSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'catalog';
    }

    #[\Override]
    public static function place(): int
    {
        return 40;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['catalog'];
    }

    #[\Override]
    public function compilerPasses(): iterable
    {
        yield [new WhatIsSoldPass()];
    }

    #[\Override]
    public function uniqueKeys(): array
    {
        return [
            AsAttributeType::TAG => 'key',
            AsMeasurementFamily::TAG => 'key',
        ];
    }
}
