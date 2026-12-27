<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application\FieldType;

use Yiggle\Hive\Form\Domain\Calculation\CalculationSettings;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Pricing\Domain\FieldType\FieldPriceInterface;
use Yiggle\Hive\Pricing\Domain\FieldType\PriceItem;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * The result times the price of one: 12.5 m² at 20 each, or the result itself as an amount at 1 each.
 *
 * @internal
 */
#[AsFieldType(CoreFieldType::CALCULATION)]
final readonly class CalculationPrice implements FieldPriceInterface
{
    #[\Override]
    public function priceItems(array $config, mixed $value, Currency $currency): array
    {
        $price = FieldConfig::of($config)->nullableFloat('price') ?? 0.0;
        $minor = \is_numeric($value) && $value > 0 && $price > 0 ? $currency->toMinor(round((float) $value * $price, 6)) : 0;

        return $minor > 0 ? [new PriceItem(1, $minor, description: $this->receiptDescription($config, $value, $currency))] : [];
    }

    #[\Override]
    public function receiptDescription(array $config, mixed $value, Currency $currency): ?string
    {
        $settings = CalculationSettings::of($config);
        $price = $currency->toMinor(FieldConfig::of($config)->get('price'));
        if (! \is_numeric($value) || $settings->unit === '' || $price <= 0) {
            return null;
        }
        $locale = \Locale::getDefault();

        return \sprintf('%s × %s', $settings->text((float) $value, $locale), new MoneyFormatter()->amount($price, $currency, $locale));
    }

    #[\Override]
    public function triggersReceiptUpdate(array $config): bool
    {
        return Currency::isPositive(FieldConfig::of($config)->get('price'));
    }
}
