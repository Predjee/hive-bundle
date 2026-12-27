<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Condition;

use Yiggle\Hive\Form\Application\OptionSource\KnownChoices;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FixedOptionsFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\KnownAnswerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\RowContainerFieldTypeInterface;

/**
 * And what value a rule compares against (`options`, `yes_no`, `number`, `date` or `text`). Shared by the condition
 * builder and the export filters.
 *
 * @internal
 */
final readonly class ConditionFieldTypes
{
    public function __construct(
        private FieldTypeRegistryInterface $registry,
        private KnownChoices $known = new KnownChoices(),
    ) {
    }

    /**
     * Types with their own options (FixedOptionsFieldTypeInterface) list the stored values under `choices`; what the site
     * knows by itself has them per list, so a rule can use one before the form is saved.
     *
     * @param bool $withLists they are long in a big catalogue, so a screen with many conditions gets them once
     *
     * @return array<string, array{operators: list<string>, values: string, answers: bool, rows: bool, choices?: list<string>, lists?: array<string, list<array{value: string, label: string}>>}>
     */
    public function all(?string $locale = null, bool $withLists = true): array
    {
        $types = [];
        foreach ($this->registry->all() as $key => $handler) {
            $types[$key] = [
                'operators' => array_map(
                    static fn (ConditionOperator $operator): string => $operator->value,
                    array_values($handler->getSupportedConditionOperators()),
                ),
                'values' => $handler->getValueKind()->value,
                'answers' => $handler->takesAnswers(),
                'rows' => $handler instanceof RowContainerFieldTypeInterface,
            ];
            if ($handler instanceof FixedOptionsFieldTypeInterface) {
                $types[$key]['choices'] = $handler->getFixedOptionValues();
            }
            if ($withLists && $handler instanceof KnownAnswerFieldTypeInterface) {
                $types[$key]['lists'] = $this->known->lists($locale);
            }
        }

        return $types;
    }

    /**
     * Empty for types whose options the editor sets.
     *
     * @return list<array{value: string, label: string}>
     */
    public function fixedOptions(string $type, string $locale): array
    {
        $handler = $this->registry->has($type) ? $this->registry->get($type) : null;
        if (! $handler instanceof FixedOptionsFieldTypeInterface) {
            return [];
        }

        return array_map(static fn (string $value): array => [
            'value' => $value,
            'label' => $handler->getFixedOptionLabel($value, $locale),
        ], $handler->getFixedOptionValues());
    }
}
