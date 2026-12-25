<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Condition;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\Condition\VisibilityMap;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * @internal
 */
final readonly class ConditionEvaluator implements ConditionEvaluatorInterface
{
    public function __construct(
        private ConditionRuleMatcher $rules = new ConditionRuleMatcher(),
    ) {
    }

    public function isSatisfied(ConditionSet $conditions, array $answers): bool
    {
        foreach ($conditions->rules as $rule) {
            if (! \is_array($answers[$rule->field->stepUuid] ?? null) || ! array_key_exists($rule->field->fieldName, $answers[$rule->field->stepUuid])) {
                return false;
            }
        }
        $matches = array_map(fn (ConditionRule $rule): bool => $this->rules->matches($rule, $answers[$rule->field->stepUuid][$rule->field->fieldName]), $conditions->rules);

        return $conditions->match === 'all' ? ! \in_array(false, $matches, true) : \in_array(true, $matches, true);
    }

    public function visibleFields(FormInterface $form, array $submittedData): VisibilityMap
    {
        $steps = iterator_to_array($form->getSteps(), false);
        usort($steps, static fn (Step $a, Step $b): int => $a->getPosition() <=> $b->getPosition());
        $visibility = [];
        $stepVisibility = [];
        $visibleAnswers = [];
        foreach ($steps as $step) {
            $stepUuid = $step->getUuid();
            $stepVisible = $this->allows($step->getConditions(), $visibleAnswers);
            $stepVisibility[$stepUuid] = $stepVisible;
            $visibility[$stepUuid] = [];
            foreach (self::inOrder($step->getStepFields()) as $stepField) {
                $name = $stepField->getField()->getName();
                $visible = $stepVisible && $this->allows($stepField->getConditions(), $visibleAnswers);
                $visibility[$stepUuid][$name] = $visible;
                if ($visible) {
                    $visibleAnswers[$stepUuid][$name] = $this->sanitize($stepField->getField()->getConfig(), $submittedData[$stepUuid][$name] ?? null, $visibleAnswers);
                }
            }
        }

        return new VisibilityMap($visibility, $stepVisibility, $visibleAnswers);
    }

    public function visibleRowFields(array $rowFields, array $row, array $answers): array
    {
        $visible = [];
        $rowAnswers = [];
        foreach ($rowFields as $rowField) {
            if (! \is_array($rowField) || ! \is_string($rowField['name'] ?? null)) {
                continue;
            }

            $name = $rowField['name'];
            $context = $this->rowContext($answers, $rowAnswers);
            $conditions = $this->conditionsFrom($rowField['conditions'] ?? null);
            $visible[$name] = $conditions === null || $this->isSatisfied($conditions, $context);
            if ($visible[$name]) {
                $rowAnswers[$name] = $this->sanitize($rowField, $row[$name] ?? null, $context);
            }
        }

        return $visible;
    }

    public function hiddenOptionValues(array $config, array $answers): array
    {
        $options = $config['options'] ?? null;
        if (! \is_array($options)) {
            return [];
        }

        $hidden = [];
        foreach ($options as $option) {
            if (! \is_array($option) || ! isset($option['value']) || ! \is_scalar($option['value'])) {
                continue;
            }

            $conditions = $this->conditionsFrom($option['conditions'] ?? null);
            if ($conditions !== null && ! $this->isSatisfied($conditions, $answers)) {
                $hidden[] = (string) $option['value'];
            }
        }

        return $hidden;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, array<string, mixed>> $answers
     */
    private function sanitize(array $config, mixed $value, array $answers): mixed
    {
        if (\is_array($config['rowFields'] ?? null) && \is_array($value)) {
            return $this->sanitizeRows($config['rowFields'], $value, $answers);
        }

        $hidden = $this->hiddenOptionValues($config, $answers);
        if ($hidden === []) {
            return $value;
        }

        $isHidden = static fn (mixed $item): bool => \is_scalar($item) && \in_array((string) $item, $hidden, true);
        if (\is_array($value)) {
            return array_values(array_filter($value, static fn (mixed $item): bool => ! $isHidden($item)));
        }

        return $isHidden($value) ? null : $value;
    }

    /**
     * @param array<mixed> $rowFields
     * @param array<mixed> $rows
     * @param array<string, array<string, mixed>> $answers
     * @return array<mixed>
     */
    private function sanitizeRows(array $rowFields, array $rows, array $answers): array
    {
        $result = [];
        foreach ($rows as $key => $row) {
            if (\is_array($row)) {
                $result[$key] = $this->sanitizeRow($rowFields, $row, $answers);
            }
        }

        return $result;
    }

    /**
     * Only the visible row fields the row answered.
     *
     * @param array<mixed> $rowFields
     * @param array<mixed> $row
     * @param array<string, array<string, mixed>> $answers
     * @return array<string, mixed>
     */
    private function sanitizeRow(array $rowFields, array $row, array $answers): array
    {
        $rowAnswers = [];
        foreach (self::namedRowFields($rowFields) as $name => $rowField) {
            $context = $this->rowContext($answers, $rowAnswers);
            if ($this->isShown($rowField, $context)) {
                $rowAnswers[$name] = $this->sanitize($rowField, $row[$name] ?? null, $context);
            }
        }

        return array_intersect_key($rowAnswers, $row);
    }

    /**
     * @param array<mixed> $rowFields
     * @return \Generator<string, array<mixed>>
     */
    private static function namedRowFields(array $rowFields): \Generator
    {
        foreach ($rowFields as $rowField) {
            if (\is_array($rowField) && \is_string($rowField['name'] ?? null)) {
                yield $rowField['name'] => $rowField;
            }
        }
    }

    /**
     * @param array<mixed> $rowField
     * @param array<string, array<string, mixed>> $context
     */
    private function isShown(array $rowField, array $context): bool
    {
        $conditions = $this->conditionsFrom($rowField['conditions'] ?? null);

        return $conditions === null || $this->isSatisfied($conditions, $context);
    }

    /**
     * @param array<string, array<string, mixed>> $answers
     * @param array<string, mixed> $rowAnswers
     * @return array<string, array<string, mixed>>
     */
    private function rowContext(array $answers, array $rowAnswers): array
    {
        return [
            ...$answers,
            ConditionFieldReference::CURRENT_ROW => $rowAnswers,
        ];
    }

    private function conditionsFrom(mixed $data): ?ConditionSet
    {
        if (! \is_array($data) || ($data['rules'] ?? []) === []) {
            return null;
        }

        try {
            return ConditionSet::fromArray($data);
        } catch (\InvalidArgumentException) {
            return null;
        }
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
