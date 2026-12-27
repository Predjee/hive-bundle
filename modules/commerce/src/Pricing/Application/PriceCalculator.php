<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Condition\VisibilityMap;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineContext;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineGoods;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineOrigin;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineUnit;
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
        private SaleSources $sources = new SaleSources(),
    ) {
        $this->fieldLines = new FieldPriceLines($prices);
    }

    #[\Override]
    public function pricesFieldType(string $fieldType): bool
    {
        return $this->prices->prices($fieldType);
    }

    #[\Override]
    public function canCost(string $fieldType, array $config): bool
    {
        return $this->prices->of($fieldType)?->triggersReceiptUpdate($config) ?? false;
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

        $this->addSourceLines($form, $settings->getCurrency(), $submittedData, $pending);
        $this->sources->answering($submittedData, fn () => $this->addFieldLines($form, $submittedData, $visibility, $pending, $currency));
        $receipt = $this->taxes->price($pending, $form, $submittedData);
        $unmet = $this->discount->addTo($receipt, $form, $submittedData);

        return new Receipt($receipt->lines(), $receipt->totalMinor(), $settings->getCurrency(), $receipt->buyer, $unmet);
    }

    /**
     * @param array<string, mixed> $answers
     */
    private function addFieldLines(FormInterface $form, array $answers, VisibilityMap $visibility, PendingReceipt $pending, Currency $currency): void
    {
        foreach ($form->getSteps() as $step) {
            $stepData = $answers[$step->getUuid()] ?? null;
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

    /**
     * @param array<string, mixed> $answers
     */
    private function addSourceLines(FormInterface $form, string $currency, array $answers, PendingReceipt $receipt): void
    {
        foreach ($this->sources->linesFor($form, $currency, $answers) as $key => $sourceLines) {
            foreach ($sourceLines as $line) {
                $receipt->addTaxed($line->totalMinor(), [
                    TaxCategory::PRICES_EXCLUDE_TAX_KEY => ! $line->includesTax,
                ], static fn (PricedAmount $amount): ReceiptLine => new ReceiptLine(
                    $line->label,
                    $amount->grossMinor,
                    context: new ReceiptLineContext(description: $line->description, goods: new ReceiptLineGoods($line->articleNumber, $line->customerText, $line->contents)),
                    vatParts: $amount->vatParts,
                    unit: new ReceiptLineUnit(quantity: $line->quantity, minor: $amount->unitMinor ?? $line->unitMinor, includesVat: $amount->includesVat, lineInsteadMinor: $amount->likewise($line->usualMinor === null ? null : $line->quantity * $line->usualMinor)),
                    origin: new ReceiptLineOrigin(sourceKey: self::LINE_SOURCE_PREFIX . $key, itemReference: $line->itemReference),
                ), $line->taxCategory, $line->supplyKind, $line->quantity);
            }
        }
    }
}
