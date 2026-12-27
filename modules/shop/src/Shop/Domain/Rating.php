<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * What customers think of a product together, of the reviews that are shown.
 *
 * @internal
 */
final readonly class Rating
{
    public function __construct(
        public float $average,
        public int $count,
    ) {
    }

    /**
     * Out of five.
     */
    public function wholeStars(): int
    {
        return (int) round($this->average);
    }
}
