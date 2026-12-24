<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * Every field of a form with the step and placement it sits in, as the structure rules read and name them.
 *
 * @internal
 */
final class PlacedFields
{
    private function __construct()
    {
    }

    /**
     * @return iterable<array{Step, StepField, Field}>
     */
    public static function of(FormInterface $form): iterable
    {
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                yield [$step, $stepField, $stepField->getField()];
            }
        }
    }

    /**
     * What an editor calls the field: its label, else its name.
     */
    public static function label(Field $field): string
    {
        return $field->getLabel() ?: $field->getName();
    }
}
