<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Domain\Receipt\BuyerKind;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Vat\VatPart;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Types;
use Yiggle\Hive\Tax\Application\Regime\TaxLine;
use Yiggle\Hive\Tax\Application\Regime\TaxQuote;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tax\Domain\Model\TaxAddress;

/**
 * Taxed lines wait until the whole sale is known, so every line's tax is decided in one quote. An item's own category
 * and supply kind come before the field's; a price without a category carries no tax.
 *
 * @internal
 * @phpstan-import-type Config from Types
 */
final class PendingReceipt
{
    /**
     * @var list<ReceiptLine|TaxedLine>
     */
    private array $lines = [];

    public function add(ReceiptLine $line): void
    {
        $this->lines[] = $line;
    }

    /**
     * @param Config $config the field's tax settings: its category, what it sells and whether its prices exclude tax
     * @param \Closure(PricedAmount): ReceiptLine $line
     * @param int|null $units how many the amount is for, of a price that loses the seller's own tax for a buyer who pays
     *                        none, such as a product sold to a business abroad; null keeps the amount as it is
     */
    public function addTaxed(int $cents, array $config, \Closure $line, ?TaxCategory $itemCategory = null, ?SupplyKind $itemSupplyKind = null, ?int $units = null): void
    {
        $category = $itemCategory ?? TaxCategory::fromConfig($config[TaxCategory::CONFIG_KEY] ?? null);
        if ($category === null) {
            $this->lines[] = $line(new PricedAmount($cents, [], true));

            return;
        }

        $includesTax = ($config[TaxCategory::PRICES_EXCLUDE_TAX_KEY] ?? false) !== true;
        $kind = $itemSupplyKind ?? SupplyKind::fromConfig($config[SupplyKind::CONFIG_KEY] ?? null) ?? SupplyKind::Admission;
        $this->lines[] = new TaxedLine($cents, $category, $includesTax, $kind, $line, $units);
    }

    /**
     * @param \Closure(): CustomerTaxProfile $customer read only when a line carries tax
     * @param \Closure(): ?TaxAddress $delivery read only then too: where goods go when that is another address
     */
    public function price(TaxQuoter $taxes, \Closure $customer, \Closure $delivery): ReceiptLines
    {
        // Asking whether tax is charged reads the settings, so only a receipt with taxed lines asks.
        $taxLines = $this->taxLines();
        if ($taxLines !== [] && ! $taxes->chargesTax()) {
            $taxLines = [];
        }
        $profile = $taxLines === [] ? null : $customer();
        $quote = $profile === null ? null : $taxes->quote($profile, $taxLines, $delivery());
        $home = $this->homeQuote($taxes, $quote, $taxLines);
        $receipt = new ReceiptLines(BuyerKind::fromBusiness($profile->business ?? false));
        foreach ($this->lines as $index => $line) {
            $receipt->add($line instanceof ReceiptLine ? $line : self::priced($line, self::key($index), $quote, $home));
        }

        return $receipt;
    }

    /**
     * What a buyer at home would pay, only when a line loses that tax.
     *
     * @param list<TaxLine> $taxLines
     */
    private function homeQuote(TaxQuoter $taxes, ?TaxQuote $quote, array $taxLines): ?TaxQuote
    {
        return $quote !== null && array_any($this->lines, static fn (ReceiptLine|TaxedLine $line, int $index): bool => $line instanceof TaxedLine && $line->losesTax($quote->decisionFor(self::key($index))))
            ? $taxes->quote(new CustomerTaxProfile(), $taxLines)
            : null;
    }

    /**
     * @return list<TaxLine>
     */
    private function taxLines(): array
    {
        $taxLines = [];
        foreach ($this->lines as $index => $line) {
            if ($line instanceof TaxedLine) {
                $taxLines[] = new TaxLine(self::key($index), $line->category, $line->supplyKind, $line->minor, $line->includesTax);
            }
        }

        return $taxLines;
    }

    /**
     * Its amount as entered without a tax quote, else with the tax the quote decided for it.
     */
    private static function priced(TaxedLine $line, string $key, ?TaxQuote $quote, ?TaxQuote $home): ReceiptLine
    {
        if ($quote === null) {
            return ($line->line)(new PricedAmount($line->minor, [], $line->includesTax));
        }
        $untaxed = $home === null ? null : $line->withoutTax($quote->decisionFor($key), $home->decisionFor($key));
        if ($untaxed !== null) {
            return ($line->line)($untaxed);
        }
        $part = VatPart::forLine($quote->decisionFor($key), $line->minor, $line->includesTax);

        return ($line->line)(new PricedAmount($part->grossMinor, [$part], $line->includesTax));
    }

    private static function key(int $index): string
    {
        return 'line-' . $index;
    }
}
