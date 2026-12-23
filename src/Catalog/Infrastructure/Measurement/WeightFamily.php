<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Measurement;

use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Measurement\MeasurementFamilyInterface;
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

/**
 * Stored in milligrams.
 *
 * @internal
 */
#[AsMeasurementFamily('weight')]
final readonly class WeightFamily implements MeasurementFamilyInterface
{
    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.measurement.weight';
    }

    #[\Override]
    public function units(): array
    {
        return [
            new Unit('mg', 'mg', 1),
            new Unit('g', 'g', 1_000),
            new Unit('kg', 'kg', 1_000_000),
        ];
    }
}
