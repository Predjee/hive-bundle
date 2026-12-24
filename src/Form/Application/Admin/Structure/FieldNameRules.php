<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Application\Admin\StepFieldInput;
use Yiggle\Hive\Form\Application\Admin\StepInput;
use Yiggle\Hive\Form\Application\Validation\FormLocation;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Shared\Application\Url\SubmissionFlowQuery;

/**
 * Field names become form names and keys of the stored answers, and a prefill name a parameter of the form's link:
 * each must be usable and unique, or the public form breaks or one answer silently overwrites another.
 *
 * @internal
 */
final class FieldNameRules
{
    private const string NAME = '/^[A-Za-z0-9_][A-Za-z0-9_-]{0,63}$/D';

    private function __construct()
    {
    }

    /**
     * @param list<StepInput> $stepInputs
     *
     * @throws InvalidFormDefinition
     */
    public static function assert(array $stepInputs): void
    {
        self::assertPrefillNames($stepInputs);
        foreach ($stepInputs as $stepInput) {
            self::assertFieldNames($stepInput);
        }
    }

    /**
     * @throws InvalidFormDefinition
     */
    private static function assertFieldNames(StepInput $stepInput): void
    {
        $fieldInputs = array_values($stepInput->fields);
        $problem = self::problem(array_map(static fn (StepFieldInput $input): string => $input->field->name, $fieldInputs), $stepInput->title);
        if ($problem !== null) {
            throw new InvalidFormDefinition($problem[1], location: FormLocation::of($stepInput->id, $fieldInputs[$problem[0]]->id));
        }
        foreach ($fieldInputs as $fieldInput) {
            $problem = self::problem(self::rowNames($fieldInput), $fieldInput->displayName());
            if ($problem !== null) {
                throw new InvalidFormDefinition($problem[1], location: FormLocation::of($stepInput->id, $fieldInput->id, $problem[0]));
            }
        }
    }

    /**
     * @return list<string> the names of a repeatable field's rows; none for another field
     */
    private static function rowNames(StepFieldInput $fieldInput): array
    {
        $rows = $fieldInput->field->rawConfig['rowFields'] ?? null;

        return \is_array($rows) ? array_map(static fn (mixed $row): string => \is_array($row) && \is_scalar($row['name'] ?? null) ? (string) $row['name'] : '', array_values($rows)) : [];
    }

    /**
     * @param list<string> $names
     *
     * @return array{int, string}|null the position of the first unusable name and why
     */
    private static function problem(array $names, string $owner): ?array
    {
        $seen = [];
        foreach ($names as $index => $name) {
            if (preg_match(self::NAME, $name) !== 1) {
                return [$index, \sprintf('"%s" in "%s" is not a valid name (key). Use letters, digits, - and _ only, without spaces.', $name, $owner)];
            }
            if (isset($seen[$name])) {
                return [$index, \sprintf('The name (key) "%s" is used more than once in "%s". Every field needs its own name.', $name, $owner)];
            }
            $seen[$name] = true;
        }

        return null;
    }

    /**
     * A prefill name must survive in a URL without encoding and name one field.
     *
     * @param list<StepInput> $stepInputs
     *
     * @throws InvalidFormDefinition
     */
    private static function assertPrefillNames(array $stepInputs): void
    {
        $seen = [];
        foreach (self::prefillNames($stepInputs) as [$param, $location]) {
            if (preg_match(self::NAME, $param) !== 1 || \in_array($param, SubmissionFlowQuery::RESERVED, true)) {
                throw new InvalidFormDefinition(\sprintf('"%s" cannot be used as a name in the link. Use letters, digits, - and _ only, without spaces.', $param), location: $location);
            }
            if (isset($seen[$param])) {
                throw new InvalidFormDefinition(\sprintf('The name in the link "%s" is used by more than one field. Every field needs its own name.', $param), location: $location);
            }
            $seen[$param] = true;
        }
    }

    /**
     * @param list<StepInput> $stepInputs
     *
     * @return iterable<array{string, ?FormLocation}> each field's prefill name, where one is set
     */
    private static function prefillNames(array $stepInputs): iterable
    {
        foreach ($stepInputs as $stepInput) {
            foreach ($stepInput->fields as $fieldInput) {
                $param = self::prefillName($fieldInput);
                if ($param !== null) {
                    yield [$param, FormLocation::of($stepInput->id, $fieldInput->id)];
                }
            }
        }
    }

    private static function prefillName(StepFieldInput $fieldInput): ?string
    {
        $param = $fieldInput->field->rawConfig['prefillParam'] ?? null;

        return \is_string($param) && trim($param) !== '' ? trim($param) : null;
    }
}
