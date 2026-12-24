<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Yiggle\Hive\Form\Domain\Model\Field;

/**
 * The rows of a repeatable field: there are some, each has a label, holds no role and shows on conditions that exist.
 *
 * @internal
 */
final class FormRowProblems
{
    private function __construct()
    {
    }

    /**
     * @return list<string>
     */
    public static function of(Field $field, bool $holdsRows, string $label, ConditionReferenceCheck $references): array
    {
        $rows = self::rowsByName($field);
        $problems = $holdsRows && $rows === [] ? [\sprintf('%s has no fields to repeat.', ucfirst($label))] : [];
        foreach ($rows as $rowName => $row) {
            $problems = [...$problems, ...self::rowProblems($row, \sprintf('row field "%s" of %s', $rowName, $label), array_keys($rows), $references)];
        }

        return $problems;
    }

    /**
     * @param array<mixed>      $row
     * @param list<string|int>  $rowNames
     *
     * @return list<string>
     */
    private static function rowProblems(array $row, string $rowLabel, array $rowNames, ConditionReferenceCheck $references): array
    {
        $problems = [];
        if (($row['role'] ?? '') !== '') {
            $problems[] = \sprintf('%s is used for business or tax details, which a field inside a group cannot be.', ucfirst($rowLabel));
        }
        if (! \is_string($row['label'] ?? null) || trim($row['label']) === '') {
            $problems[] = \sprintf('%s has no label.', ucfirst($rowLabel));
        }

        return [
            ...$problems,
            ...$references->visibility(ConditionReferenceCheck::conditions($row['conditions'] ?? null), ($row['required'] ?? false) === true, $rowLabel, array_map('strval', $rowNames)),
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private static function rowsByName(Field $field): array
    {
        $rows = $field->getConfig()['rowFields'] ?? null;
        $byName = [];
        foreach (\is_array($rows) ? $rows : [] as $row) {
            if (\is_array($row) && \is_string($row['name'] ?? null)) {
                $byName[$row['name']] = $row;
            }
        }

        return $byName;
    }
}
