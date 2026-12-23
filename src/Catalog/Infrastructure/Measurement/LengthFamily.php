<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Measurement;

use Yiggle\Hive\Catalog\Domain\Measurement\AsMeasurementFamily;
use Yiggle\Hive\Catalog\Domain\Measurement\MeasurementFamilyInterface;
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

/**
 * Stored in micrometres.
 *
 * @internal
 */
#[AsMeasurementFamily('length')]
final readonly class LengthFamily implements MeasurementFamilyInterface
{
    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.measurement.length';
    }

    #[\Override]
    public function units(): array
    {
        return [
            new Unit('mm', 'mm', 1_000),
            new Unit('cm', 'cm', 10_000),
            new Unit('m', 'm', 1_000_000),
        ];
    }
}
