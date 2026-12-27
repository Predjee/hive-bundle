<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * What belongs to a line's label: its description, the group and item it stands under, the article number, and what the customer wants on it.
 *
 * @internal
 */
final readonly class ReceiptLineContext
{
    public function __construct(
        public ?string $description = null,
        public ?string $groupKey = null,
        public ?string $groupTitle = null,
        public ?string $itemTitle = null,
        public ?string $articleNumber = null,
        public ?string $customerText = null,
    ) {
    }
}
