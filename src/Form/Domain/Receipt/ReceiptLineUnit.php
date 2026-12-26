<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * How many of what price as entered, with or without VAT; without a price the line is a single item at its amount.
 * `lineInsteadMinor` is what the whole line costs without what makes it cheaper, as the customer reads amounts.
 *
 * @internal
 */
final readonly class ReceiptLineUnit
{
    public function __construct(
        public int $quantity = 1,
        public ?int $minor = null,
        public bool $includesVat = true,
        public ?int $lineInsteadMinor = null,
    ) {
    }
}
