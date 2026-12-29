<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Form;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;

/**
 * Which forms sell products: the checkout, and a form with a choice of products.
 *
 * @internal
 */
final class ProductForms
{
    public static function sells(FormInterface $form): bool
    {
        return $form->getKind() === CheckoutFormKind::KEY
            || array_any([...$form->getSteps()], static fn (Step $step): bool => array_any($step->getStepFields(), static fn (StepField $stepField): bool => array_any($stepField->getField()->getOptionSources(), static fn (string $source): bool => str_starts_with($source, ProductOptions::KEY . ':'))));
    }
}
