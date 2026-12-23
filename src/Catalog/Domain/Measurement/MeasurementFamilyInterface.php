<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Measurement;

/**
 * A kind of measurement: units that convert exactly into one base unit, in which every value is stored. Register an
 * implementation with {@see AsMeasurementFamily}.
 *
 * @api
 */
interface MeasurementFamilyInterface
{
    /**
     * Translation key (domain `admin`, EN and NL) of the family's name.
     */
    public function labelKey(): string;

    /**
     * @return non-empty-list<Unit> from small to large; the base unit has factor 1 and need not be offered
     */
    public function units(): array;
}
