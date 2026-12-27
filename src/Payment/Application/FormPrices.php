<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shared\Domain\Types;

/**
 * Whether a form's questions carry a price: a price field, also inside a repeating group, or a base price on
 * a question. A fixed amount and order lines are commerce settings and come on top, see `FormPaymentProfileInterface`.
 *
 * @phpstan-import-type Config from Types
 *
 * @internal
 */
final readonly class FormPrices
{
    public function __construct(
        private PriceCalculatorInterface $prices,
    ) {
    }

    public function onFields(FormInterface $form): bool
    {
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                if ($this->priceable($stepField)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * A base price, or a type that is priced on the field itself or in one of its rows.
     */
    private function priceable(StepField $stepField): bool
    {
        if (self::positive($stepField->getBasePrice())) {
            return true;
        }
        $field = $stepField->getField();

        return $this->priced($field->getType(), $field->getConfig())
            || array_any(FieldConfig::of($field->getConfig())->rowFields(), fn (array $row): bool => $this->priced(\is_string($row['type'] ?? null) ? $row['type'] : '', $row));
    }

    /**
     * What options from a source cost is only known when they are shown.
     *
     * @param Config $config
     */
    private function priced(string $type, array $config): bool
    {
        return $this->prices->pricesFieldType($type) && ((\is_string($config['optionSource'] ?? null) && $config['optionSource'] !== '') || $this->prices->canCost($type, $config));
    }

    private static function positive(?string $amount): bool
    {
        return $amount !== null && is_numeric($amount) && (float) $amount > 0;
    }
}
