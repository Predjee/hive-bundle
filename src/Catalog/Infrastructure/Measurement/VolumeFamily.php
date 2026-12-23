<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Measurement;

use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Measurement\MeasurementFamilyInterface;
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

/**
 * Stored in microlitres.
 *
 * @internal
 */
#[AsMeasurementFamily('volume')]
final readonly class VolumeFamily implements MeasurementFamilyInterface
{
    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.measurement.volume';
    }

    #[\Override]
    public function units(): array
    {
        return [
            new Unit('ml', 'ml', 1_000),
            new Unit('cl', 'cl', 10_000),
            new Unit('l', 'l', 1_000_000),
        ];
    }
}
