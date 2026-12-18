<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * The tax per category and rate. A category without tax says why: a VATEX code, a text, or both.
 *
 * @api
 */
final readonly class EInvoiceTaxSubtotal
{
    public function __construct(
        public string $category,
        public int $ratePpm,
        public int $taxableMinor,
        public int $taxMinor,
        public ?string $exemptionReasonCode = null,
        public ?string $exemptionReason = null,
    ) {
    }

    public function plus(int $taxableMinor, int $taxMinor): self
    {
        return new self($this->category, $this->ratePpm, $this->taxableMinor + $taxableMinor, $this->taxMinor + $taxMinor, $this->exemptionReasonCode, $this->exemptionReason);
    }
}
