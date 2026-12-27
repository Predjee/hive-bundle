<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;

/**
 * Whether the rules of a condition still point at fields and options that exist, and whether a required field can ever
 * be shown.
 *
 * @phpstan-type FieldIndex array<string, array<string, array{options: list<string>|null}>>
 * @internal
 */
final readonly class ConditionReferenceCheck
{
    private const array OPTION_OPERATORS = [ConditionOperator::Is, ConditionOperator::IsNot, ConditionOperator::IsOneOf, ConditionOperator::IsNoneOf];

    /**
     * @param FieldIndex $fields
     */
    public function __construct(
        private array $fields,
    ) {
    }

    /**
     * Null for missing or unreadable data, so it reads as no condition.
     */
    public static function conditions(mixed $data): ?ConditionSet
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
     * @param list<string> $rowFields
     *
     * @return list<string>
     */
    public function visibility(?ConditionSet $conditions, bool $required, string $label, array $rowFields = []): array
    {
        $problems = $this->problems($conditions, $label, $rowFields);
        if ($problems === [] && $required && $conditions?->contradicts() === true) {
            $problems[] = \sprintf('%s is required, but its visibility rules contradict each other, so it is never shown.', ucfirst($label));
        }

        return $problems;
    }

    /**
     * @param list<string> $rowFields
     *
     * @return list<string>
     */
    public function problems(?ConditionSet $conditions, string $owner, array $rowFields = []): array
    {
        $problems = [];
        foreach ($conditions->rules ?? [] as $rule) {
            $problems = [...$problems, ...$this->ruleProblems($rule, $owner, $rowFields)];
        }

        return $problems;
    }

    /**
     * @param list<string> $rowFields
     *
     * @return list<string>
     */
    private function ruleProblems(ConditionRule $rule, string $owner, array $rowFields): array
    {
        $reference = $rule->field;
        if ($reference->stepUuid === ConditionFieldReference::CURRENT_ROW) {
            return \in_array($reference->fieldName, $rowFields, true)
                ? []
                : [\sprintf('A rule of %s refers to the row field "%s", which no longer exists.', $owner, $reference->fieldName)];
        }
        $source = $this->fields[$reference->stepUuid][$reference->fieldName] ?? null;
        if ($source === null) {
            return [\sprintf('A rule of %s refers to the field "%s", which no longer exists.', $owner, $reference->fieldName)];
        }
        if ($source['options'] === null || ! \in_array($rule->operator, self::OPTION_OPERATORS, true)) {
            return [];
        }

        return self::optionProblems($rule, $source['options'], $owner);
    }

    /**
     * @param list<string> $options
     *
     * @return list<string>
     */
    private static function optionProblems(ConditionRule $rule, array $options, string $owner): array
    {
        $problems = [];
        foreach (\is_array($rule->value) ? $rule->value : [$rule->value] as $value) {
            if (\is_scalar($value) && ! \in_array((string) $value, $options, true)) {
                $problems[] = \sprintf('A rule of %s refers to the option "%s" of "%s", which no longer exists.', $owner, (string) $value, $rule->field->fieldName);
            }
        }

        return $problems;
    }
}
