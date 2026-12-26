<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Website;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What a visitor reads as the price of a product or variant.
 *
 * @api
 */
final readonly class Offer
{
    /**
     * @param Money      $price  the lowest, when variants differ
     * @param bool       $from   whether another variant costs more
     * @param Money|null $before the lowest price of the time before a reduction; null when this is none
     * @param UnitPrice|null $perUnit of what costs `price`; null when it has no contents to compare
     * @param \DateTimeImmutable|null $until when the sale it is in ends; null for no sale or one without an end
     */
    public function __construct(
        public Money $price,
        public bool $from = false,
        public ?Money $before = null,
        public ?UnitPrice $perUnit = null,
        public ?\DateTimeImmutable $until = null,
    ) {
    }
}
