<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Validation\FormLocation;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * A form of a kind holds only the field types its kind offers, also in repeatable rows, and keeps the steps its kind
 * requires.
 *
 * @internal
 */
final readonly class FormKindRules
{
    public function __construct(
        private FormKindRegistry $kinds = new FormKindRegistry(),
    ) {
    }

    /**
     * @throws InvalidFormDefinition
     */
    public function assert(FormInterface $form): void
    {
        $kind = $this->kinds->of($form);
        if ($kind === null) {
            return;
        }
        $this->assertFieldTypes($form);
        $present = self::kindStepsOf($form);
        foreach ($kind->requiredSteps() as $required) {
            if (! isset($present[$required->key])) {
                throw new InvalidFormDefinition(\sprintf('The step "%s" is needed for this kind of form and cannot be removed.', $required->title));
            }
        }
    }

    /**
     * @throws InvalidFormDefinition
     */
    private function assertFieldTypes(FormInterface $form): void
    {
        foreach (PlacedFields::of($form) as [$step, $stepField, $field]) {
            foreach ([$field->getType(), ...FieldConfig::of($field->getConfig())->rowFieldTypes()] as $type) {
                if (! $this->kinds->allowsFieldType($form, $type)) {
                    throw new InvalidFormDefinition(\sprintf('The field "%s" cannot be used in this kind of form.', PlacedFields::label($field)), location: FormLocation::of($step->getUuid(), $stepField->getUuid()));
                }
            }
        }
    }

    /**
     * @return array<string, true> the keys of the steps the form's kind placed
     */
    private static function kindStepsOf(FormInterface $form): array
    {
        $present = [];
        foreach ($form->getSteps() as $step) {
            if ($step->getKindStep() !== null) {
                $present[$step->getKindStep()] = true;
            }
        }

        return $present;
    }
}
