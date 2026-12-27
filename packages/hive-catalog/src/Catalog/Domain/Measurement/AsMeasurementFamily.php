<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Measurement;

/**
 * Registers a measurement family under its key. Keys are unique; a duplicate fails the container build.
 *
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsMeasurementFamily
{
    public const string TAG = 'yiggle_hive.catalog.measurement_family';

    public function __construct(
        public string $key,
    ) {
    }
}
