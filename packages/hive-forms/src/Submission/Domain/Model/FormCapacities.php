<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * A place is one registration, or one row of the repeatable group the form names; an option with places inside such a
 * group takes one place per row that chooses it. How many places are taken already is not its concern.
 *
 * @internal
 * @phpstan-type OptionCounts array<string, array<string, array<string, int>>>
 */
final readonly class FormCapacities
{
    private const string ROW_FIELD_SEPARATOR = '.';

    /**
     * @param OptionCounts $options places per option value, for choice fields with a capacity on at least one option
     * @param array<string, array<string, array{string, string}|null>> $rowFields group and row field per key of an option
     *                                                                              field inside a repeatable group
     * @param array{string, string}|null $placeRows step uuid and name of the group whose rows are the places
     */
    private function __construct(
        private FormInterface $form,
        private array $options,
        private array $rowFields,
        private ?array $placeRows,
    ) {
    }

    public static function of(FormInterface $form): self
    {
        $placeGroup = $form->getAvailabilitySettings()->getPlacePerRowOf();
        $options = [];
        $rowFields = [];
        $placeRows = null;
        foreach (CapacityFields::of($form) as [$stepUuid, $field]) {
            foreach (CapacityFields::optionFields($field->getName(), $field->getConfig()) as $key => [$places, $row]) {
                $options[$stepUuid][$key] = $places;
                $rowFields[$stepUuid][$key] = $row;
            }
            if ($field->getName() === $placeGroup && FieldConfig::of($field->getConfig())->rowFields() !== []) {
                $placeRows = [$stepUuid, $field->getName()];
            }
        }

        return new self($form, $options, $rowFields, $placeRows);
    }

    public static function rowField(string $group, string $field): string
    {
        return $group . self::ROW_FIELD_SEPARATOR . $field;
    }

    public function hasOptionPlaces(): bool
    {
        return $this->options !== [];
    }

    public function countsRows(): bool
    {
        return $this->placeRows !== null;
    }

    /**
     * One, or one per row of the group whose rows are the places.
     *
     * @param array<string, mixed> $answers answers per step
     */
    public function places(array $answers): int
    {
        if ($this->placeRows === null) {
            return 1;
        }
        [$stepUuid, $group] = $this->placeRows;
        $stepAnswers = $answers[$stepUuid] ?? null;

        return \count(self::rows(\is_array($stepAnswers) ? ($stepAnswers[$group] ?? null) : null));
    }

    /**
     * @param iterable<array<string, mixed>> $submissions answers per step
     */
    public function placesTaken(iterable $submissions): int
    {
        $places = 0;
        foreach ($submissions as $answers) {
            $places += $this->places($answers);
        }

        return $places;
    }

    public function placesOf(string $stepUuid, string $field, string $value): int
    {
        return $this->options[$stepUuid][$field][$value] ?? 0;
    }

    /**
     * One per chosen option, and one per row that chooses it inside a repeatable group.
     *
     * @param iterable<array<string, mixed>> $submissions answers per step
     * @return OptionCounts
     */
    public function count(iterable $submissions): array
    {
        $counts = [];
        foreach ($submissions as $answers) {
            foreach ($this->chosenOptions($answers) as [$stepUuid, $key, $value]) {
                $counts[$stepUuid][$key][$value] = ($counts[$stepUuid][$key][$value] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * @param array<string, mixed> $answers answers per step
     *
     * @return iterable<array{string, string, string}> step uuid, field key and value of each chosen option with places
     */
    private function chosenOptions(array $answers): iterable
    {
        foreach ($this->options as $stepUuid => $fields) {
            $stepAnswers = $answers[$stepUuid] ?? null;
            if (\is_array($stepAnswers)) {
                yield from $this->chosenInStep($stepAnswers, (string) $stepUuid, $fields);
            }
        }
    }

    /**
     * @param array<mixed>                     $stepAnswers
     * @param array<string, array<string, int>> $fields places per option value, by field key
     *
     * @return iterable<array{string, string, string}>
     */
    private function chosenInStep(array $stepAnswers, string $stepUuid, array $fields): iterable
    {
        foreach ($fields as $key => $places) {
            foreach ($this->chosen($stepAnswers, $stepUuid, (string) $key) as $value) {
                if (isset($places[$value])) {
                    yield [$stepUuid, (string) $key, $value];
                }
            }
        }
    }

    /**
     * The step of the first option these answers choose more often than it has places left beside those taken.
     *
     * @param OptionCounts         $taken
     * @param array<string, mixed> $answers answers per step
     */
    public function overbookedStep(array $taken, array $answers): ?string
    {
        foreach (self::entries($this->count([$answers])) as [$stepUuid, $key, $value, $chosen]) {
            if (($taken[$stepUuid][$key][$value] ?? 0) + $chosen > $this->placesOf($stepUuid, $key, $value)) {
                return $stepUuid;
            }
        }

        return null;
    }

    /**
     * @param OptionCounts $counts
     *
     * @return iterable<array{string, string, string, int}> step uuid, field key, option value and count
     */
    private static function entries(array $counts): iterable
    {
        foreach ($counts as $stepUuid => $fields) {
            foreach ($fields as $key => $values) {
                foreach ($values as $value => $count) {
                    yield [(string) $stepUuid, (string) $key, (string) $value, $count];
                }
            }
        }
    }

    /**
     * @return \Generator<int, array{string, string, string, ItemReference}> step uuid, field name, option value, item
     */
    public function optionItems(): \Generator
    {
        foreach ($this->options as $stepUuid => $fields) {
            foreach ($fields as $name => $options) {
                foreach (array_keys($options) as $value) {
                    yield [(string) $stepUuid, (string) $name, (string) $value, ItemReference::option($this->form->getUuid(), (string) $stepUuid, (string) $name, (string) $value)];
                }
            }
        }
    }

    /**
     * Once per row.
     *
     * @param array<mixed> $stepAnswers
     * @return list<string>
     */
    private function chosen(array $stepAnswers, string $stepUuid, string $key): array
    {
        $row = $this->rowFields[$stepUuid][$key] ?? null;
        if ($row === null) {
            return self::values($stepAnswers[$key] ?? null);
        }

        $chosen = [];
        foreach (self::rows($stepAnswers[$row[0]] ?? null) as $answers) {
            $chosen = [...$chosen, ...self::values($answers[$row[1]] ?? null)];
        }

        return $chosen;
    }

    /**
     * @return list<string>
     */
    private static function values(mixed $chosen): array
    {
        return array_values(array_map(strval(...), array_filter(\is_array($chosen) ? $chosen : [$chosen], \is_scalar(...))));
    }

    /**
     * Anything that is not a numbered row is ignored.
     *
     * @return list<array<mixed>>
     */
    private static function rows(mixed $group): array
    {
        $rows = [];
        foreach (\is_array($group) ? $group : [] as $index => $row) {
            if (ctype_digit((string) $index) && \is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
