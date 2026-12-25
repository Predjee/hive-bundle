<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * Where a price came from: the answer or the line source, a discount code, and the item it reserves.
 *
 * @internal
 */
final readonly class ReceiptLineOrigin
{
    public function __construct(
        public ?string $sourceField = null,
        public ?string $sourceKey = null,
        public ?string $sourceOption = null,
        public ?string $discountCode = null,
        public ?string $itemReference = null,
    ) {
    }
}
