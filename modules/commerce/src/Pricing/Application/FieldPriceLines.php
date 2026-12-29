<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineContext;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineOrigin;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineUnit;
use Yiggle\Hive\Pricing\Application\FieldType\FieldPriceRegistry;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Types;

/**
 * @internal
 * @phpstan-import-type Config from Types
 */
final readonly class FieldPriceLines
{
    private const string REPEATABLE_GROUP = 'repeatable_group';

    public function __construct(
        private FieldPriceRegistry $prices,
    ) {
    }

    public function add(StepField $stepField, mixed $value, PendingReceipt $receipt, Currency $currency): void
    {
        $field = $stepField->getField();
        $name = $field->getName();
        $fallback = $field->getLabel();
        $config = $field->getConfig();
        $type = $field->getType();

        if (self::isEmpty($value)) {
            $this->addBasePrice($stepField, $config, $fallback, $receipt, $currency);

            return;
        }

        if ($type === self::REPEATABLE_GROUP) {
            $group = new PriceGroup($name, (string) ($config['receiptLabel'] ?? $config['label'] ?? $fallback));
            $this->addGroup($group, $config, $value, $receipt, $currency, $field->getUuid());
            $this->addBasePrice($stepField, $config, $fallback, $receipt, $currency, $group);

            return;
        }

        if ($this->prices->prices($type)) {
            $this->addAnswer($config, $type, $value, $fallback, $receipt, $currency, new PricePlace($field->getUuid()));
        }
        $this->addBasePrice($stepField, $config, $fallback, $receipt, $currency);
    }

    /**
     * @param Config $groupConfig
     */
    private function addGroup(PriceGroup $group, array $groupConfig, mixed $groupValue, PendingReceipt $receipt, Currency $currency, string $sourceField): void
    {
        $rowFields = $groupConfig['rowFields'] ?? [];
        if (! \is_array($groupValue) || ! \is_array($rowFields) || $rowFields === []) {
            return;
        }

        foreach (self::rows($groupValue) as $index => $row) {
            $itemTitle = (FieldConfig::of($groupConfig)->nullableString('rowLabel') ?? '#') . ' ' . ($index + 1);
            foreach (array_filter($rowFields, \is_array(...)) as $rowField) {
                $this->addRowField($group, $rowField, $row, $itemTitle, $receipt, $currency, new PricePlace($sourceField));
            }
        }
    }

    /**
     * A group inside a row adds its own rows under its own key.
     *
     * @param array<mixed> $rowField
     * @param array<mixed> $row
     */
    private function addRowField(PriceGroup $group, array $rowField, array $row, string $itemTitle, PendingReceipt $receipt, Currency $currency, PricePlace $place): void
    {
        $type = (string) ($rowField['type'] ?? '');
        $name = (string) ($rowField['name'] ?? '');
        $value = $row[$name] ?? null;
        $label = (string) ($rowField['receiptLabel'] ?? $rowField['label'] ?? $name);
        if ($type === '' || $name === '' || self::isEmpty($value)) {
            return;
        }
        if ($type === self::REPEATABLE_GROUP) {
            $this->addGroup(new PriceGroup($group->key . '.' . $name, $label), $rowField, $value, $receipt, $currency, $place->sourceField);

            return;
        }
        if ($this->prices->prices($type)) {
            $this->addAnswer($rowField, $type, $value, $label, $receipt, $currency, $place->inRow($group, $itemTitle, $name));
        }
    }

    /**
     * @param Config $config
     */
    private function addAnswer(array $config, string $type, mixed $value, string $fallbackLabel, PendingReceipt $receipt, Currency $currency, PricePlace $place): void
    {
        $price = $this->prices->of($type);
        $label = (string) ($config['receiptLabel'] ?? $config['label'] ?? $fallbackLabel);
        foreach ($price?->priceItems($config, $value, $currency) ?? [] as $item) {
            if ($item->totalMinor() <= 0) {
                continue;
            }
            $receipt->addTaxed($item->totalMinor(), $config, static fn (PricedAmount $amount): ReceiptLine => new ReceiptLine(
                $label,
                $amount->grossMinor,
                context: new ReceiptLineContext(description: self::description($item->description, $label), groupKey: $place->group?->key, groupTitle: $place->group?->title, itemTitle: $place->itemTitle),
                vatParts: $amount->vatParts,
                unit: new ReceiptLineUnit(quantity: $item->quantity, minor: $amount->unitMinor ?? $item->unitMinor, includesVat: $amount->includesVat),
                origin: new ReceiptLineOrigin(sourceField: $place->sourceField, sourceKey: $place->sourceKey, sourceOption: $item->optionValue, surcharge: $item->isSurcharge),
            ), $item->taxCategory, $item->supplyKind, ($config[TaxCategory::PRICES_LOSE_TAX_KEY] ?? false) === true ? $item->quantity : null);
        }
    }

    /**
     * @param Config $config
     */
    private function addBasePrice(StepField $stepField, array $config, string $fallback, PendingReceipt $receipt, Currency $currency, ?PriceGroup $group = null): void
    {
        $baseMinor = $currency->toMinor($stepField->getBasePrice());
        if ($baseMinor <= 0) {
            return;
        }

        $sourceField = $stepField->getField()->getUuid();
        $receipt->addTaxed($baseMinor, $config, static fn (PricedAmount $amount): ReceiptLine => new ReceiptLine(
            (string) ($config['receiptLabel'] ?? $config['label'] ?? $fallback),
            $amount->grossMinor,
            context: new ReceiptLineContext(groupKey: $group?->key, groupTitle: $group?->title),
            vatParts: $amount->vatParts,
            unit: new ReceiptLineUnit(minor: $baseMinor, includesVat: $amount->includesVat),
            origin: new ReceiptLineOrigin(sourceField: $sourceField),
        ));
    }

    /**
     * @param array<mixed> $value
     * @return list<array<mixed>>
     */
    private static function rows(array $value): array
    {
        $rows = [];
        foreach ($value as $key => $row) {
            if (ctype_digit((string) $key) && \is_array($row)) {
                $rows[(int) $key] = $row;
            }
        }
        ksort($rows);

        return array_values($rows);
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /**
     * "Lunch" as answer to the field "Lunch" adds nothing.
     */
    private static function description(?string $description, string $label): ?string
    {
        return $description === null || mb_strtolower(trim($description)) === mb_strtolower(trim($label)) ? null : $description;
    }
}
