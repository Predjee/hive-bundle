<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\WholeNumber;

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
        foreach (FieldConfig::of($config)->namedRowFields() as $rowName => $rowField) {
            $places = self::capacities($rowField);
            if ($places !== []) {
                yield FormCapacities::rowField($name, $rowName) => [$places, [$name, $rowName]];
            }
        }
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
            $capacity = \is_array($option) ? WholeNumber::of($option['capacity'] ?? null) : null;
            if ($capacity !== null && $capacity >= 0 && \is_scalar($option['value'] ?? null)) {
                $places[(string) $option['value']] = $capacity;
            }
        }

        return $places;
    }
}
