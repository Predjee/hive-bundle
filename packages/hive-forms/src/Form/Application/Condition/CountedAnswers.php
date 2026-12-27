<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Condition;

use Yiggle\Hive\Form\Application\Validation\ConditionReferenceCheck;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\FieldType\CalculatedFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;

/**
 * An answer as it counts: without the options and row fields the rules hide, and worked out by the site where the field says so.
 *
 * @internal
 */
final readonly class CountedAnswers
{
    public function __construct(
        private ConditionRuleMatcher $rules,
        private ?FieldTypeRegistryInterface $types,
    ) {
    }

    /**
     * @param array<string, array<string, mixed>> $answers
     */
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

    /**
     * @param array<mixed>                        $rowFields
     * @param array<string, mixed>                $row
     * @param array<string, array<string, mixed>> $answers visible answers outside the row
     *
     * @return array<string, bool>
     */
    public function visibleRowFields(array $rowFields, array $row, array $answers): array
    {
        $visible = [];
        $rowAnswers = [];
        foreach (self::namedRowFields($rowFields) as $name => $rowField) {
            $context = $this->rowContext($answers, $rowAnswers);
            $visible[$name] = $this->isShown($rowField, $context);
            if ($visible[$name]) {
                $rowAnswers[$name] = $this->answer(self::typeOf($rowField), $rowField, $row[$name] ?? null, $context);
            }
        }

        return $visible;
    }

    /**
     * @param array<string, mixed>                $config
     * @param array<string, array<string, mixed>> $answers
     *
     * @return list<string>
     */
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

            $conditions = ConditionReferenceCheck::conditions($option['conditions'] ?? null);
            if ($conditions !== null && ! $this->isSatisfied($conditions, $answers)) {
                $hidden[] = (string) $option['value'];
            }
        }

        return $hidden;
    }

    /**
     * What the site works out itself, or what was given without the options that are not offered.
     *
     * @param array<string, mixed> $config
     * @param array<string, array<string, mixed>> $answers
     */
    public function answer(string $type, array $config, mixed $value, array $answers): mixed
    {
        $calculated = $this->calculatedType($type);

        return $calculated === null ? $this->sanitize($config, $value, $answers) : $calculated->calculate($config, $answers);
    }

    public function isCalculated(string $type): bool
    {
        return $this->calculatedType($type) instanceof CalculatedFieldTypeInterface;
    }

    private function calculatedType(string $type): ?CalculatedFieldTypeInterface
    {
        $handler = $this->types?->has($type) === true ? $this->types->get($type) : null;

        return $handler instanceof CalculatedFieldTypeInterface ? $handler : null;
    }

    /**
     * @param array<mixed> $rowField
     */
    private static function typeOf(array $rowField): string
    {
        return \is_string($rowField['type'] ?? null) ? $rowField['type'] : '';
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
        $calculated = [];
        foreach (self::namedRowFields($rowFields) as $name => $rowField) {
            $context = $this->rowContext($answers, $rowAnswers);
            if ($this->isShown($rowField, $context)) {
                $rowAnswers[$name] = $this->answer(self::typeOf($rowField), $rowField, $row[$name] ?? null, $context);
                $calculated[$name] = $this->isCalculated(self::typeOf($rowField));
            }
        }

        return array_intersect_key($rowAnswers, $row + array_filter($calculated));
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
        $conditions = ConditionReferenceCheck::conditions($rowField['conditions'] ?? null);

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
}
