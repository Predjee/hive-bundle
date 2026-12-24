<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The fields of a form whose options have places, read from their settings: a whole, non-negative capacity per
 * option, also on the fields of a repeatable group's rows.
 *
 * @internal
 */
final class CapacityFields
{
    private function __construct()
    {
    }

    /**
     * @return iterable<array{string, Field}> each field with the uuid of its step
     */
    public static function of(FormInterface $form): iterable
    {
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                yield [$step->getUuid(), $stepField->getField()];
            }
        }
    }

    /**
     * The field and the fields of its rows that give an option places, by key, with the group and row field a row
     * field sits in.
     *
     * @param array<mixed> $config
     *
     * @return iterable<string, array{array<string, int>, array{string, string}|null}>
     */
    public static function optionFields(string $name, array $config): iterable
    {
        $places = self::capacities($config);
        if ($places !== []) {
            yield $name => [$places, null];
        }
        foreach (self::rowFieldsOf($config) as $rowName => $rowField) {
            $places = self::capacities($rowField);
            if ($places !== []) {
                yield FormCapacities::rowField($name, $rowName) => [$places, [$name, $rowName]];
            }
        }
    }

    /**
     * @param array<mixed> $config
     *
     * @return array<string, array<mixed>> the row fields of a repeatable group, by name
     */
    public static function rowFieldsOf(array $config): array
    {
        $rows = [];
        foreach (\is_array($config['rowFields'] ?? null) ? $config['rowFields'] : [] as $rowField) {
            if (\is_array($rowField) && \is_string($rowField['name'] ?? null) && $rowField['name'] !== '') {
                $rows[$rowField['name']] = $rowField;
            }
        }

        return $rows;
    }

    /**
     * @param array<mixed> $config
     *
     * @return array<string, int> places per option value
     */
    private static function capacities(array $config): array
    {
        $places = [];
        foreach (\is_array($config['options'] ?? null) ? $config['options'] : [] as $option) {
            if (\is_array($option) && \is_scalar($option['value'] ?? null) && is_numeric($option['capacity'] ?? null) && (int) $option['capacity'] >= 0) {
                $places[(string) $option['value']] = (int) $option['capacity'];
            }
        }

        return $places;
    }
}
