<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Tax;

/**
 * In minor units; a discount row is negative.
 *
 * @internal
 */
final readonly class TaxRowAmounts
{
    public function __construct(
        public int $netMinor = 0,
        public int $taxMinor = 0,
        public int $grossMinor = 0,
    ) {
    }
}
