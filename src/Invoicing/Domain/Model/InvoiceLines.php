<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * The lines as the customer saw them, in the invoice's currency, with net and tax summed from them and the tax breakdown
 * per rate. The total is what was paid or refunded, which the lines add up to.
 *
 * @phpstan-import-type Tax from InvoiceInterface
 * @phpstan-import-type Line from InvoiceInterface
 * @phpstan-import-type TaxRow from InvoiceInterface
 * @internal
 */
#[ORM\Embeddable]
final class InvoiceLines
{
    /**
     * "One", UN/ECE Recommendation 20.
     */
    public const string UNIT_CODE = 'C62';

    #[ORM\Column(name: 'net_cents', type: 'integer')]
    private int $netMinor;

    #[ORM\Column(name: 'tax_cents', type: 'integer')]
    private int $taxMinor;

    /**
     * @var list<TaxRow>
     */
    #[ORM\Column(name: 'vat_breakdown', type: 'json')]
    private array $breakdown;

    /**
     * @param list<Line> $lines
     */
    private function __construct(
        #[ORM\Column(name: 'currency', type: 'string', length: 3)]
        private string $currency,
        #[ORM\Column(name: 'line_items', type: 'json')]
        private array $lines,
        #[ORM\Column(name: 'total_cents', type: 'integer')]
        private int $totalMinor,
    ) {
        $this->netMinor = array_sum(array_column($lines, 'netMinor'));
        $this->taxMinor = array_sum(array_column($lines, 'taxMinor'));
        $this->breakdown = self::taxRows($lines);
    }

    public static function ofOrder(Order $order): self
    {
        return new self($order->getCurrency(), array_map(self::line(...), $order->getLines()), $order->getTotal()->minor);
    }

    /**
     * The same lines with negative amounts, for a credit note of the whole invoice.
     */
    public function negated(): self
    {
        return new self($this->currency, array_map(static fn (array $line): array => [
            ...$line,
            'unitPriceMinor' => -$line['unitPriceMinor'],
            'netMinor' => -$line['netMinor'],
            'taxMinor' => -$line['taxMinor'],
            'grossMinor' => -$line['grossMinor'],
        ], $this->lines), -$this->totalMinor);
    }

    /**
     * One negative line per refunded item, with what the customer paid for it after the discount.
     */
    public static function ofRefund(Refund $refund): self
    {
        $orderLines = self::orderLinesById($refund->getOrder());
        $lines = [];
        foreach ($refund->getLines() as $refunded) {
            $orderLine = $orderLines[$refunded['line']] ?? throw new \LogicException('A refund line belongs to an order line.');
            $lines[] = self::refunded(self::line($orderLine), $refunded['quantity'], $refunded['grossMinor'], $refunded['taxMinor']);
        }

        return new self($refund->getOrder()->getCurrency(), $lines, -$refund->getAmountMinor());
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function totalMinor(): int
    {
        return $this->totalMinor;
    }

    public function netMinor(): int
    {
        return $this->netMinor;
    }

    public function taxMinor(): int
    {
        return $this->taxMinor;
    }

    /**
     * @return list<Line>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    /**
     * @return list<TaxRow>
     */
    public function breakdown(): array
    {
        return $this->breakdown;
    }

    public function isReverseCharged(): bool
    {
        return array_any($this->breakdown, static fn (array $row): bool => $row['scheme'] === TaxScheme::ReverseCharge->value);
    }

    /**
     * @return Line
     */
    private static function line(OrderLine $line): array
    {
        $tax = $line->getTaxDecision();

        return [
            'kind' => $line->getKind()->value,
            'label' => trim(($line->getItemTitle() !== null ? $line->getItemTitle() . ' – ' : '') . $line->getLabel() . ($line->getDescription() !== null ? ': ' . $line->getDescription() : '')),
            'quantity' => $line->getQuantity(),
            'unitPriceMinor' => $line->getUnitPriceMinor(),
            'unitPriceIncludesTax' => $line->isUnitPriceIncludingTax(),
            'netMinor' => $line->getNetMinor(),
            'taxMinor' => $line->getTaxMinor(),
            'grossMinor' => $line->getGrossMinor(),
            'unitCode' => self::UNIT_CODE,
            'tax' => $tax === null ? null : self::tax($tax),
        ];
    }

    /**
     * @return array<int, OrderLine>
     */
    private static function orderLinesById(Order $order): array
    {
        $lines = [];
        foreach ($order->getLines() as $line) {
            if ($line->getId() !== null) {
                $lines[$line->getId()] = $line;
            }
        }

        return $lines;
    }

    /**
     * A unit price that does not divide evenly would not add up to the line, so the line becomes one unit; so does a
     * refund of an amount, which sends no units back.
     *
     * @param Line $line
     *
     * @return Line
     */
    private static function refunded(array $line, int $quantity, int $grossMinor, int $taxMinor): array
    {
        $even = $quantity > 0 && $grossMinor % $quantity === 0;

        return [
            ...$line,
            'label' => $even || $quantity === 0 ? $line['label'] : $quantity . ' × ' . $line['label'],
            'quantity' => $even ? $quantity : 1,
            'unitPriceMinor' => -($even ? intdiv($grossMinor, $quantity) : $grossMinor),
            'unitPriceIncludesTax' => true,
            'netMinor' => -($grossMinor - $taxMinor),
            'taxMinor' => -$taxMinor,
            'grossMinor' => -$grossMinor,
        ];
    }

    /**
     * @return Tax
     */
    private static function tax(TaxDecision $tax): array
    {
        $category = InvoiceTaxCategory::of($tax);

        return [
            'category' => $tax->category->value,
            'ratePpm' => $tax->ratePpm,
            'jurisdiction' => $tax->jurisdiction->code(),
            'scheme' => $tax->scheme->value,
            'supplyKind' => $tax->supplyKind?->value,
            'name' => $tax->taxName,
            'code' => $category->value,
            'exemptionReason' => $category->exemptionReasonCode(),
        ];
    }

    /**
     * @param list<Line> $lines
     *
     * @return list<TaxRow>
     */
    private static function taxRows(array $lines): array
    {
        $rows = [];
        foreach ($lines as $line) {
            $tax = $line['tax'];
            if ($tax === null) {
                continue;
            }
            $code = $tax['code'] ?? null;
            $key = implode('|', [$tax['ratePpm'], $tax['scheme'], $tax['jurisdiction'], $tax['name'], $code]);
            $rows[$key] ??= [
                'ratePpm' => $tax['ratePpm'],
                'scheme' => $tax['scheme'],
                'jurisdiction' => $tax['jurisdiction'],
                'name' => $tax['name'],
                'code' => $code,
                'exemptionReason' => $tax['exemptionReason'] ?? null,
                'netMinor' => 0,
                'taxMinor' => 0,
                'grossMinor' => 0,
            ];
            $rows[$key]['netMinor'] += $line['netMinor'];
            $rows[$key]['taxMinor'] += $line['taxMinor'];
            $rows[$key]['grossMinor'] += $line['grossMinor'];
        }

        return array_values($rows);
    }
}
