<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Yiggle\Hive\Form\Domain\Calculation\Formula;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Whether every calculation can be read and only uses questions that come before it.
 *
 * @internal
 */
final readonly class CalculationCheck implements FormDefinitionCheckInterface
{
    #[\Override]
    public function problems(FormInterface $form): array
    {
        $problems = [];
        $earlier = [];
        foreach ($form->formSteps()->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $label = \sprintf('"%s" in step "%s"', $field->getLabel() ?: $field->getName(), $step->getTitle());
                $problems = [...$problems, ...self::ofField($field->getType(), $field->getConfig(), $label, $earlier), ...self::ofRows($field, $label, $earlier)];
                $earlier = [...$earlier, ...self::namesOf($field)];
            }
        }

        return $problems;
    }

    /**
     * @param list<string> $earlier
     *
     * @return list<string>
     */
    private static function ofRows(Field $field, string $label, array $earlier): array
    {
        $problems = [];
        foreach (FieldConfig::of($field->getConfig())->namedRowFields() as $name => $row) {
            $problems = [...$problems, ...self::ofField((string) ($row['type'] ?? ''), $row, \sprintf('row field "%s" of %s', $name, $label), $earlier)];
            $earlier[] = (string) $name;
        }

        return $problems;
    }

    /**
     * @param array<string, mixed> $config
     * @param list<string>         $earlier
     *
     * @return list<string>
     */
    private static function ofField(string $type, array $config, string $label, array $earlier): array
    {
        if ($type !== CoreFieldType::CALCULATION) {
            return [];
        }
        $formula = Formula::of(FieldConfig::of($config)->string('formula'));
        if ($formula === null) {
            return [\sprintf('The calculation %s has no formula that can be worked out.', $label)];
        }

        return array_map(
            static fn (string $name): string => \sprintf('The calculation %s uses "%s", which is no question before it.', $label, $name),
            array_values(array_diff($formula->names(), $earlier)),
        );
    }

    /**
     * @return list<string>
     */
    private static function namesOf(Field $field): array
    {
        $name = $field->getName();

        return [$name, ...array_map(static fn (int|string $row): string => $name . '.' . $row, array_keys(FieldConfig::of($field->getConfig())->namedRowFields()))];
    }
}
