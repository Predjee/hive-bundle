<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application;

use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * Order lines of the form's kind are only known per order, so such a form may use every category.
 *
 * @internal
 */
final readonly class FormTaxCategories
{
    public function __construct(
        private OptionSourceRegistry $optionSources,
        private OrderLineSourceRegistry $lineSources,
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
    ) {
    }

    /**
     * @return list<TaxCategory>
     */
    public function of(FormInterface $form): array
    {
        if ($this->lineSources->servesKind($form->getKind())) {
            return TaxCategory::cases();
        }

        $categories = [...$this->ofFixedAmount($form), ...$this->onFields($form)];

        return array_values(array_filter(
            TaxCategory::cases(),
            static fn (TaxCategory $category): bool => \in_array($category, $categories, true),
        ));
    }

    /**
     * @return list<TaxCategory>
     */
    private function ofFixedAmount(FormInterface $form): array
    {
        $fixed = $this->paymentSettings->settingsFor($form)->getFixedAmountWithTax();
        $category = $fixed->taxCategory();

        return $fixed->amount() === null || $category === null ? [] : [$category];
    }

    /**
     * @return list<TaxCategory>
     */
    private function onFields(FormInterface $form): array
    {
        $categories = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $categories = [...$categories, ...$this->ofField($stepField->getField())];
            }
        }

        return $categories;
    }

    /**
     * @return list<TaxCategory>
     */
    private function ofField(Field $field): array
    {
        $categories = self::fromConfig($field->getConfig());
        $source = $field->getOptionSource();
        foreach ($source === null ? [] : $this->optionSources->options($source) as $option) {
            if ($option->taxCategory !== null) {
                $categories[] = $option->taxCategory;
            }
        }

        return $categories;
    }

    /**
     * @param array<mixed> $config
     * @return list<TaxCategory>
     */
    private static function fromConfig(array $config): array
    {
        $categories = [];
        $own = TaxCategory::fromConfig($config[TaxCategory::CONFIG_KEY] ?? null);
        if ($own !== null) {
            $categories[] = $own;
        }
        foreach (\is_array($config['rowFields'] ?? null) ? $config['rowFields'] : [] as $row) {
            if (\is_array($row)) {
                $categories = [...$categories, ...self::fromConfig($row)];
            }
        }

        return $categories;
    }
}
