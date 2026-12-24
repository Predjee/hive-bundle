<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Tax;

/**
 * Categories with the same rate share a row, as on the invoice.
 *
 * @internal
 */
final readonly class TaxBreakdownRow
{
    public TaxRowKind $kind;

    public int $netMinor;

    public int $taxMinor;

    public int $grossMinor;

    public function __construct(
        public TaxScheme $scheme,
        public int $ratePpm,
        public TaxJurisdiction $jurisdiction,
        public string $taxName,
        TaxRowAmounts $amounts = new TaxRowAmounts(),
    ) {
        $this->kind = TaxRowKind::of($scheme);
        $this->netMinor = $amounts->netMinor;
        $this->taxMinor = $amounts->taxMinor;
        $this->grossMinor = $amounts->grossMinor;
    }

    public static function of(TaxDecision $tax): self
    {
        return new self($tax->scheme, $tax->ratePpm, $tax->jurisdiction, $tax->taxName);
    }

    public static function keyOf(TaxDecision $tax): string
    {
        return implode('|', [$tax->ratePpm, $tax->scheme->value, $tax->jurisdiction->code(), $tax->taxName]);
    }

    public function plus(int $netMinor, int $taxMinor, int $grossMinor): self
    {
        return new self($this->scheme, $this->ratePpm, $this->jurisdiction, $this->taxName, new TaxRowAmounts($this->netMinor + $netMinor, $this->taxMinor + $taxMinor, $this->grossMinor + $grossMinor));
    }

    public function getPercentage(): string
    {
        return TaxDecision::percentageOf($this->ratePpm);
    }

    public function isExempt(): bool
    {
        return $this->kind === TaxRowKind::Exempt;
    }

    public function showsToConsumer(): bool
    {
        return $this->kind->showsToConsumer($this->taxMinor);
    }
}
