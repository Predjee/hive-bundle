<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * What the customer reads around a line's label: its description and the group and item it stands under.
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
    ) {
    }
}
