<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Pricing;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * Whether a form's questions carry a price: a price field, also inside a repeating group, or a base price on
 * a question. A fixed amount and order lines are commerce settings and come on top, see `FormPaymentProfileInterface`.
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
        $config = FieldConfig::of($field->getConfig());

        return $this->priced($field->getType(), $config->get('price'))
            || array_any($config->rowFields(), fn (array $row): bool => $this->priced(\is_string($row['type'] ?? null) ? $row['type'] : '', $row['price'] ?? null));
    }

    /**
     * A calculation is there for its result, so it only counts with a price.
     */
    private function priced(string $type, mixed $price): bool
    {
        return $this->prices->pricesFieldType($type) && ($type !== CoreFieldType::CALCULATION || Currency::isPositive($price));
    }

    private static function positive(?string $amount): bool
    {
        return $amount !== null && is_numeric($amount) && (float) $amount > 0;
    }
}
