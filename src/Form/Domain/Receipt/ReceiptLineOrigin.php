<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * Where a price came from: the answer or the line source, a discount code, the item it reserves, and whether it comes
 * on top of what is bought.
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
        public bool $surcharge = false,
    ) {
    }
}
