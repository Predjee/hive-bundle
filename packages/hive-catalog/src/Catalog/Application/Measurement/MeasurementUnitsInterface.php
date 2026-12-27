<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Measurement;

use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

/**
 * The units measurements are in.
 *
 * @api
 *
 * @use-only
 */
interface MeasurementUnitsInterface
{
    /**
     * @param string $family such as `weight`
     * @param string $code   such as `kg`
     */
    public function unit(string $family, string $code): ?Unit;

    /**
     * The largest unit of a family, such as the kilo; null for a family that is not registered.
     */
    public function largest(string $family): ?Unit;
}
