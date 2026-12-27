<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Yiggle\Hive\Form\Application\Condition\ConditionFieldTypes;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\RatingScale;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;

/**
 * The questions of a form an answer filter may use, with the operators and values that fit each. A repeatable group
 * offers its row fields instead.
 *
 * @internal
 * @phpstan-type FilterField array{key: string, step: string, field: string, group: ?string, groupLabel: ?string, stepTitle: string, label: string, type: string, operators: list<string>, values: string, options: list<array{value: string, label: string}>}
 * @phpstan-type FieldTypes array<string, array{operators: list<string>, values: string, choices?: list<string>}>
 */
final readonly class ExportFilterQuestions
{
    private const string REPEATABLE_GROUP = 'repeatable_group';

    public function __construct(
        private ConditionFieldTypes $conditionFields,
    ) {
    }

    /**
     * Options of a type that brings its own are labelled only when a locale is given.
     *
     * @return array<string, FilterField> per key
     */
    public function of(FormInterface $form, ?string $locale = null): array
    {
        $types = $this->conditionFields->all();
        $fields = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                foreach ($this->fieldsOf($types, $locale, $step, $stepField->getField()) as $question) {
                    $fields[$question['key']] = $question;
                }
            }
        }

        return $fields;
    }

    /**
     * @param FieldTypes $types
     * @return list<FilterField>
     */
    private function fieldsOf(array $types, ?string $locale, Step $step, Field $field): array
    {
        $label = $field->getLabel() ?: $field->getName();
        $config = $field->getConfig();
        if ($field->getType() !== self::REPEATABLE_GROUP) {
            return array_values(array_filter([$this->field($types, $locale, $step, null, $field->getName(), $label, $field->getType(), $config)]));
        }

        $fields = [];
        foreach (FieldConfig::of($config)->namedRowFields() as $name => $rowField) {
            if (! \is_string($rowField['type'] ?? null)) {
                continue;
            }
            $rowLabel = \is_string($rowField['label'] ?? null) && $rowField['label'] !== '' ? $rowField['label'] : $name;
            $fields[] = $this->field($types, $locale, $step, [$field->getName(), $label], $name, $label . ' › ' . $rowLabel, $rowField['type'], $rowField);
        }

        return array_values(array_filter($fields));
    }

    /**
     * Null for a type no condition can test.
     *
     * @param FieldTypes $types
     * @param array{string, string}|null $group the name and label of the repeatable group the field is a row field of
     * @param array<mixed> $config
     * @return FilterField|null
     */
    private function field(array $types, ?string $locale, Step $step, ?array $group, string $name, string $label, string $type, array $config): ?array
    {
        $operators = $types[$type]['operators'] ?? [];
        if ($operators === []) {
            return null;
        }

        $key = implode('::', array_filter([$step->getUuid(), $group[0] ?? null, $name], static fn (?string $part): bool => $part !== null));

        return [
            'key' => $key,
            'step' => $step->getUuid(),
            'field' => $name,
            'group' => $group[0] ?? null,
            'groupLabel' => $group[1] ?? null,
            'stepTitle' => $step->getTitle(),
            'label' => $label,
            'type' => $type,
            'operators' => $operators,
            'values' => $types[$type]['values'],
            'options' => $locale !== null && isset($types[$type]['choices']) ? $this->conditionFields->fixedOptions($type, $locale) : self::choices($type, $types[$type]['values'], $config),
        ];
    }

    /**
     * @param array<mixed> $config
     * @return list<array{value: string, label: string}>
     */
    private static function choices(string $type, string $kind, array $config): array
    {
        if ($type === CoreFieldType::RATING) {
            return array_map(static fn (int $value): array => [
                'value' => (string) $value,
                'label' => (string) $value,
            ], RatingScale::of($config)->values());
        }

        return match ($kind) {
            'yes_no' => [
                [
                    'value' => '1',
                    'label' => self::text($config['yesLabel'] ?? null) ?? '',
                ],
                [
                    'value' => '0',
                    'label' => self::text($config['noLabel'] ?? null) ?? '',
                ],
            ],
            'options' => self::options($config['options'] ?? null),
            default => [],
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function options(mixed $options): array
    {
        $choices = [];
        foreach (\is_array($options) ? $options : [] as $option) {
            if (\is_array($option) && isset($option['value']) && \is_scalar($option['value']) && (string) $option['value'] !== '') {
                $choices[] = [
                    'value' => (string) $option['value'],
                    'label' => self::text($option['label'] ?? null) ?? (string) $option['value'],
                ];
            }
        }

        return $choices;
    }

    private static function text(mixed $value): ?string
    {
        return \is_string($value) && $value !== '' ? $value : null;
    }
}
