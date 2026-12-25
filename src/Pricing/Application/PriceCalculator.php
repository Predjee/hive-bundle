<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineContext;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineOrigin;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineUnit;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Payment\Domain\Model\FixedAmount;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Pricing\Application\FieldType\FieldPriceRegistry;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * Always worked out on the server.
 *
 * @internal
 */
final readonly class PriceCalculator implements PriceCalculatorInterface
{
    public const string LINE_SOURCE_PREFIX = 'line-source:';

    private FieldPriceLines $fieldLines;

    public function __construct(
        private FieldPriceRegistry $prices,
        private ConditionEvaluatorInterface $conditionEvaluator,
        private ReceiptTaxes $taxes = new ReceiptTaxes(),
        private ReceiptDiscount $discount = new ReceiptDiscount(),
        private ?FormPaymentSettingsRepositoryInterface $paymentSettings = null,
        private OrderLineSourceRegistry $lineSources = new OrderLineSourceRegistry(),
    ) {
        $this->fieldLines = new FieldPriceLines($prices);
    }

    #[\Override]
    public function pricesFieldType(string $fieldType): bool
    {
        return $this->prices->prices($fieldType);
    }

    #[\Override]
    public function getReceipt(FormInterface $form, array $submittedData): ReceiptInterface
    {
        $visibility = $this->conditionEvaluator->visibleFields($form, $submittedData);
        $submittedData = $visibility->filter($submittedData);
        $settings = $this->paymentSettings?->settingsFor($form) ?? new PaymentSettings();
        $pending = new PendingReceipt();

        $currency = Currency::of($settings->getCurrency());
        self::addFixedAmount($form->getTitle(), $settings->getFixedAmountWithTax(), $currency, $pending);

        foreach ($form->getSteps() as $step) {
            $stepData = $submittedData[$step->getUuid()] ?? null;
            if (! \is_array($stepData)) {
                continue;
            }
            foreach ($step->getStepFields() as $stepField) {
                $name = $stepField->getField()->getName();
                if ($visibility->isVisible($step->getUuid(), $name)) {
                    $this->fieldLines->add($stepField, $stepData[$name] ?? null, $pending, $currency);
                }
            }
        }

        $this->addSourceLines($form, $settings->getCurrency(), $pending);
        $receipt = $this->taxes->price($pending, $form, $submittedData);
        $this->discount->addTo($receipt, $form, $submittedData);

        return new Receipt($receipt->lines(), $receipt->totalMinor(), $settings->getCurrency(), $receipt->buyer);
    }

    private static function addFixedAmount(string $label, FixedAmount $fixed, Currency $currency, PendingReceipt $receipt): void
    {
        $minor = $currency->toMinor($fixed->amount());
        if ($minor <= 0) {
            return;
        }

        $receipt->addTaxed($minor, [
            TaxCategory::PRICES_EXCLUDE_TAX_KEY => $fixed->pricesExcludeTax(),
        ], static fn (PricedAmount $amount): ReceiptLine => new ReceiptLine(
            $label,
            $amount->grossMinor,
            vatParts: $amount->vatParts,
            unit: new ReceiptLineUnit(minor: $minor, includesVat: $amount->includesVat),
        ), $fixed->taxCategory());
    }

    private function addSourceLines(FormInterface $form, string $currency, PendingReceipt $receipt): void
    {
        foreach ($this->lineSources->linesFor($form, $currency) as $key => $sourceLines) {
            foreach ($sourceLines as $line) {
                $receipt->addTaxed($line->totalMinor(), [
                    TaxCategory::PRICES_EXCLUDE_TAX_KEY => ! $line->includesTax,
                ], static fn (PricedAmount $amount): ReceiptLine => new ReceiptLine(
                    $line->label,
                    $amount->grossMinor,
                    context: new ReceiptLineContext(description: $line->description),
                    vatParts: $amount->vatParts,
                    unit: new ReceiptLineUnit(quantity: $line->quantity, minor: $amount->unitMinor ?? $line->unitMinor, includesVat: $amount->includesVat),
                    origin: new ReceiptLineOrigin(sourceKey: self::LINE_SOURCE_PREFIX . $key, itemReference: $line->itemReference),
                ), $line->taxCategory, $line->supplyKind, $line->quantity);
            }
        }
    }
}
