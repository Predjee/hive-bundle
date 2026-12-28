<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * Units of one product that go in a box.
 *
 * @api
 */
final readonly class GoodsToPick
{
    /**
     * @param string      $lineId       what `send()` gets the units back by
     * @param string|null $customerText what the customer wants on it
     */
    public function __construct(
        public string $lineId,
        public string $label,
        public int $units,
        public Clues $clues = new Clues(),
        public ?string $customerText = null,
    ) {
    }

    /**
     * @internal
     */
    public function withUnits(int $units): self
    {
        return new self($this->lineId, $this->label, $units, $this->clues, $this->customerText);
    }
}
