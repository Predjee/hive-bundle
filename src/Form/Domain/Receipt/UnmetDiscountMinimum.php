<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * A discount code that works, but not yet for so little.
 *
 * @internal
 */
final readonly class UnmetDiscountMinimum
{
    public function __construct(
        public string $code,
        public int $minimumMinor,
        public int $orderedMinor,
    ) {
    }

    public function missingMinor(): int
    {
        return $this->minimumMinor - $this->orderedMinor;
    }
}
