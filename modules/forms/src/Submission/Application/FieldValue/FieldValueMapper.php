<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\FieldValue;

use Symfony\Component\Translation\TranslatableMessage;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AnswerDisplayInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\Domain\Answer\Answer;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

/**
 * An answer as people read it: option labels for option values, yes or no for a checkbox, file names for uploads and
 * labelled cells for the rows of a repeatable field.
 *
 * @internal
 */
final readonly class FieldValueMapper
{
    private const string DOMAIN = 'yiggle_hive';

    private const int FULL_WIDTH = 12;

    public function __construct(
        private FieldTypeRegistryInterface $fieldTypes,
    ) {
    }

    public function map(Field $field, mixed $value): mixed
    {
        $config = $field->getConfig();
        $display = $this->displayType($field->getType());
        if ($display !== null) {
            return $display->displayValue($config, $value);
        }

        return $this->readable($value, [
            ...$config,
            'type' => $field->getType(),
        ], \is_array($config['options'] ?? null) ? $config['options'] : [], FieldConfig::of($config)->rowFields());
    }

    /**
     * Against the question as the person saw it.
     */
    public function mapAnswer(Answer $answer): mixed
    {
        $config = $answer->field->config;

        return $this->mapFromConfig($answer->value, [
            ...$config,
            'type' => $answer->field->type,
        ], \is_array($config['options'] ?? null) ? array_values($config['options']) : [], FieldConfig::of($config)->rowFields());
    }

    /**
     * @param array<string, mixed>             $config
     * @param array<int, mixed>                $options
     * @param array<int, array<string, mixed>> $rowFields
     */
    public function mapFromConfig(mixed $value, array $config, array $options = [], array $rowFields = []): mixed
    {
        $display = $this->displayType($config['type'] ?? null);
        if ($display !== null) {
            return $display->displayValue($config, $value);
        }

        return $this->readable($value, $config, $options, $rowFields);
    }

    /**
     * @param array<string, mixed>             $config
     * @param array<int, mixed>                $options
     * @param array<int, array<string, mixed>> $rowFields
     */
    private function readable(mixed $value, array $config, array $options, array $rowFields): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }
        if (FileReference::isList($value)) {
            return array_map(static fn (FileReference $file): string => $file->name, FileReference::listFrom($value));
        }
        if (! \is_array($value)) {
            return $this->scalar($value, $config, OptionLabels::of($options));
        }
        if ($rowFields !== []) {
            return $this->rows($value, $rowFields);
        }

        return array_is_list($value) && ($value === [] || ! \is_array($value[0])) ? self::list($value, OptionLabels::of($options)) : $value;
    }

    /**
     * @param array<mixed>                     $value
     * @param array<int, array<string, mixed>> $rowFields
     *
     * @return array<mixed>
     */
    private function rows(array $value, array $rowFields): array
    {
        if (! array_is_list($value)) {
            return $this->row($rowFields, $value);
        }

        return array_map(fn (mixed $entry): mixed => \is_array($entry) ? $this->row($rowFields, $entry) : $entry, $value);
    }

    /**
     * The row's fields in the order of the question, then what the row holds beyond them.
     *
     * @param array<int, array<string, mixed>> $rowFields
     * @param array<mixed>                     $entry
     *
     * @return list<array{label: string, value: mixed, width: int}>
     */
    private function row(array $rowFields, array $entry): array
    {
        $cells = [];
        foreach ($rowFields as $rowField) {
            $name = $rowField['name'] ?? null;
            if (\is_string($name) && \array_key_exists($name, $entry)) {
                $cells[] = [
                    'label' => (string) ($rowField['label'] ?? $name),
                    'value' => $this->rowValue($rowField, $entry[$name]),
                    'width' => (int) ($rowField['width'] ?? self::FULL_WIDTH),
                ];
                unset($entry[$name]);
            }
        }
        foreach ($entry as $key => $rest) {
            $cells[] = [
                'label' => ucfirst((string) $key),
                'value' => \is_array($rest) ? self::flatten($rest) : $rest,
                'width' => self::FULL_WIDTH,
            ];
        }

        return $cells;
    }

    /**
     * @param array<string, mixed> $rowField
     */
    private function rowValue(array $rowField, mixed $value): mixed
    {
        $display = $this->displayType($rowField['type'] ?? null);
        $options = OptionLabels::of(\is_array($rowField['options'] ?? null) ? $rowField['options'] : []);

        return match (true) {
            $display !== null => $display->displayValue($rowField, $value),
            \is_array($value) => array_is_list($value) && array_all($value, static fn (mixed $one): bool => \is_scalar($one)) ? self::list($value, $options) : self::flatten($value),
            $value === null || $value === '' => $value,
            default => $this->scalar($value, $rowField, $options),
        };
    }

    /**
     * @param array<string, mixed> $config
     */
    private function scalar(mixed $value, array $config, OptionLabels $options): mixed
    {
        $label = \is_scalar($value) ? $options->labelOf((string) $value) : null;
        if ($label !== null) {
            return $label;
        }
        if (! \is_bool($value) && (! \in_array($value, ['1', '0', 1, 0], true) || ! $this->mayBeYesOrNo($config['type'] ?? null))) {
            return $value;
        }

        return self::yesOrNo(\in_array($value, [true, '1', 1], true), $config);
    }

    /**
     * One child or a score of 1 is a number, so only a question of yes or no, a box to tick or a question whose type is gone reads 1 as
     * yes.
     */
    private function mayBeYesOrNo(mixed $type): bool
    {
        $handler = \is_string($type) && $this->fieldTypes->has($type) ? $this->fieldTypes->get($type) : null;

        return $handler === null || $handler->getValueKind() === FieldValueKind::YesNo || \in_array(ConditionOperator::IsChecked, $handler->getSupportedConditionOperators(), true);
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function yesOrNo(bool $yes, array $config): string|TranslatableMessage
    {
        $label = $yes
            ? $config['receiptLabelYes'] ?? $config['yesLabel'] ?? null
            : $config['receiptLabelNo'] ?? $config['noLabel'] ?? null;
        if (\is_scalar($label) && (bool) $label) {
            return (string) $label;
        }

        return new TranslatableMessage($yes ? 'yiggle_hive.form.value.yes' : 'yiggle_hive.form.value.no', [], self::DOMAIN);
    }

    /**
     * @param list<mixed> $values
     */
    private static function list(array $values, OptionLabels $options): string
    {
        if ($options->isEmpty()) {
            return implode(', ', array_filter($values, is_scalar(...)));
        }

        return implode(', ', array_map(static fn (mixed $value): mixed => \is_scalar($value) ? $options->labelOf((string) $value) ?? $value : $value, $values));
    }

    /**
     * @param array<mixed> $value
     */
    private static function flatten(array $value): string
    {
        $scalars = array_filter($value, is_scalar(...));

        return \count($scalars) === \count($value) ? implode(', ', $scalars) : (string) json_encode($value);
    }

    private function displayType(mixed $type): ?AnswerDisplayInterface
    {
        if (! \is_string($type) || ! $this->fieldTypes->has($type)) {
            return null;
        }
        $handler = $this->fieldTypes->get($type);

        return $handler instanceof AnswerDisplayInterface ? $handler : null;
    }
}
