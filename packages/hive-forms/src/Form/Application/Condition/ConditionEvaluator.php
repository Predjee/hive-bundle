<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Condition;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\Condition\VisibilityMap;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * @internal
 */
final readonly class ConditionEvaluator implements ConditionEvaluatorInterface
{
    private CountedAnswers $counted;

    public function __construct(
        ConditionRuleMatcher $rules = new ConditionRuleMatcher(),
        ?FieldTypeRegistryInterface $types = null,
    ) {
        $this->counted = new CountedAnswers($rules, $types);
    }

    #[\Override]
    public function isSatisfied(ConditionSet $conditions, array $answers): bool
    {
        return $this->counted->isSatisfied($conditions, $answers);
    }

    #[\Override]
    public function visibleFields(FormInterface $form, array $submittedData): VisibilityMap
    {
        $steps = iterator_to_array($form->getSteps(), false);
        usort($steps, static fn (Step $a, Step $b): int => $a->getPosition() <=> $b->getPosition());
        $visibility = [];
        $stepVisibility = [];
        $answers = [];
        $calculated = [];
        foreach ($steps as $step) {
            $stepUuid = $step->getUuid();
            $stepVisibility[$stepUuid] = $this->allows($step->getConditions(), $answers);
            $visibility[$stepUuid] = [];
            foreach (self::inOrder($step->getStepFields()) as $stepField) {
                $field = $stepField->getField();
                $name = $field->getName();
                $visibility[$stepUuid][$name] = $stepVisibility[$stepUuid] && $this->allows($stepField->getConditions(), $answers);
                if ($visibility[$stepUuid][$name]) {
                    $answers[$stepUuid][$name] = $this->counted->answer($field->getType(), $field->getConfig(), $submittedData[$stepUuid][$name] ?? null, $answers);
                    $calculated[$stepUuid][$name] = $this->counted->isCalculated($field->getType());
                }
            }
        }

        return new VisibilityMap($visibility, $stepVisibility, $answers, array_map(array_filter(...), $calculated));
    }

    #[\Override]
    public function visibleRowFields(array $rowFields, array $row, array $answers): array
    {
        return $this->counted->visibleRowFields($rowFields, $row, $answers);
    }

    #[\Override]
    public function hiddenOptionValues(array $config, array $answers): array
    {
        return $this->counted->hiddenOptionValues($config, $answers);
    }

    /**
     * @param array<string, mixed> $visibleAnswers
     */
    private function allows(?ConditionSet $conditions, array $visibleAnswers): bool
    {
        return $conditions === null || $this->isSatisfied($conditions, $visibleAnswers);
    }

    /**
     * @param array<StepField> $fields
     *
     * @return list<StepField>
     */
    private static function inOrder(array $fields): array
    {
        $fields = array_values($fields);
        usort($fields, static fn (StepField $a, StepField $b): int => $a->getPosition() <=> $b->getPosition());

        return $fields;
    }
}
