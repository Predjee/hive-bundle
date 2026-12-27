<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Sulu\FixedAmountTaxValuesProvider;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * The tax rate of the fixed amount, asked like a price field's and only of a seller that charges tax.
 *
 * @internal
 */
final class FixedAmountTaxFields
{
    public const string CATEGORY = 'fixedTaxCategory';

    public const string EXCLUDES_TAX = 'fixedPricesExcludeTax';

    public const array PAYLOAD_KEYS = [self::CATEGORY, self::EXCLUDES_TAX];

    private const string SHOWN = 'fixedAmount > 0 && ' . PaymentConditions::SELLER_CHARGES_TAX . ' == true';

    public static function build(SettingsSectionBuilder $section): void
    {
        $section->singleSelect(self::CATEGORY, 'yiggle_hive.form.field.tax.rate')->colspan(4)
            ->visibleIf(self::SHOWN)
            ->choicesFrom(FixedAmountTaxValuesProvider::class);
        $section->switch(self::EXCLUDES_TAX, 'yiggle_hive.form.field.tax.excludes')->colspan(4)
            ->visibleIf(self::SHOWN)
            ->disabledIf(\sprintf('!%1$s || %1$s == "%2$s" || %1$s == "%3$s"', self::CATEGORY, TaxCategory::Exempt->value, TaxCategory::Zero->value));
    }

    /**
     * @return array<string, string|bool>
     */
    public static function read(PaymentSettings $settings): array
    {
        $fixed = $settings->getFixedAmountWithTax();

        return [
            // Before there is an amount, the rate most prices have is proposed.
            self::CATEGORY => $fixed->taxCategory()->value ?? ($fixed->amount() === null ? TaxCategory::Standard->value : ''),
            self::EXCLUDES_TAX => $fixed->pricesExcludeTax(),
        ];
    }

    /**
     * A missing or unknown rate keeps what is stored; an empty one carries no tax.
     *
     * @param array<string, mixed> $payload
     */
    public static function write(PaymentSettings $settings, array $payload): PaymentSettings
    {
        $fixed = $settings->getFixedAmountWithTax();
        $category = $payload[self::CATEGORY] ?? null;
        $excludesTax = $payload[self::EXCLUDES_TAX] ?? null;

        return $settings->withFixedAmountTax(
            match (true) {
                $category === '' => null,
                \is_string($category) => TaxCategory::tryFrom($category) ?? $fixed->taxCategory(),
                default => $fixed->taxCategory(),
            },
            \is_bool($excludesTax) ? $excludesTax : $fixed->pricesExcludeTax(),
        );
    }
}
