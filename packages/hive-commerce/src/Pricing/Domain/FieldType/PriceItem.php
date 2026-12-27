<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Domain\FieldType;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * `optionValue` is null when the field has no options. An option source's tax category and supply kind override the
 * field's.
 *
 * @api
 */
final class PriceItem
{
    /**
     * Comes on top of what is bought, such as delivery: a discount code can leave it out.
     */
    public private(set) bool $isSurcharge = false;

    public function __construct(
        public readonly int $quantity,
        public readonly int $unitMinor,
        public readonly ?string $optionValue = null,
        public readonly ?string $description = null,
        public readonly ?TaxCategory $taxCategory = null,
        public readonly ?SupplyKind $supplyKind = null,
    ) {
        if ($quantity < 1 || $unitMinor < 0) {
            throw new \InvalidArgumentException('A price item needs a positive quantity and a unit price of at least zero.');
        }
    }

    public function asSurcharge(bool $surcharge = true): self
    {
        $item = clone $this;
        $item->isSurcharge = $surcharge;

        return $item;
    }

    public function totalMinor(): int
    {
        return $this->quantity * $this->unitMinor;
    }
}
