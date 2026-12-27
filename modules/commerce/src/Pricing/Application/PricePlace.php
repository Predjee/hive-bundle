<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

/**
 * Where a priced answer goes on the receipt: the field it came from, and inside a repeating group the group, the
 * row and the row field.
 *
 * @internal
 */
final readonly class PricePlace
{
    public function __construct(
        public string $sourceField,
        public ?PriceGroup $group = null,
        public ?string $itemTitle = null,
        public ?string $sourceKey = null,
    ) {
    }

    public function inRow(PriceGroup $group, string $itemTitle, string $rowField): self
    {
        return new self($this->sourceField, $group, $itemTitle, $group->key . '.' . $rowField);
    }
}
