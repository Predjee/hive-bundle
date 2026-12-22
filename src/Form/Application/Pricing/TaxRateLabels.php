<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Pricing;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * The choices of a tax rate, "Standard rate (21%)" where the seller's country has a rate. The empty value carries no
 * tax; the second reduced rate only where the country has one.
 *
 * @internal
 */
final readonly class TaxRateLabels
{
    public function __construct(
        private TranslatorInterface $translator,
        private TaxRatePercentagesInterface $taxRates,
    ) {
    }

    /**
     * @return array<string, string> stored value => label
     */
    public function of(?string $locale = null): array
    {
        $percentages = $this->taxRates->current();
        $labels = [];
        foreach (['', ...array_map(static fn (TaxCategory $category): string => $category->value, TaxCategory::cases())] as $value) {
            if ($value === TaxCategory::SecondReduced->value && ! isset($percentages[$value])) {
                continue;
            }
            $label = $this->translator->trans('yiggle_hive.form.field.tax.' . ($value === '' ? 'none' : $value), [], 'admin', $locale);
            $labels[$value] = isset($percentages[$value])
                ? $this->translator->trans('yiggle_hive.form.field.tax.with_rate', [
                    '%label%' => $label,
                    '%rate%' => $percentages[$value],
                ], 'admin', $locale)
                : $label;
        }

        return $labels;
    }
}
