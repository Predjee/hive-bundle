<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Rows;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * A repeatable group where people say how many they want of each choice, such as two tickets for the floor. It is sent as numbers and
 * becomes a row for each, so prices, places and tickets work as they do for a group somebody fills in row by row.
 *
 * @internal
 *
 * @phpstan-import-type Option from FieldConfig
 */
final readonly class CountedRows
{
    /**
     * The value of the setting `presentation`.
     */
    public const string PRESENTATION = 'counts';

    /**
     * What the numbers are sent as, in the place of the rows.
     */
    public const string KEY = 'counts';

    /**
     * More than any group takes, so a wrong number is a message and not a full memory.
     */
    private const int MOST = 1000;

    private function __construct(
        private string $name,
        private FieldConfig $question,
    ) {
    }

    /**
     * @param array<string, mixed> $group the settings of the group
     *
     * @return self|null null when it asks more than one choice, which numbers cannot answer
     */
    public static function of(array $group): ?self
    {
        $config = FieldConfig::of($group);
        $fields = $config->namedRowFields();
        $name = array_key_first($fields);
        if ($config->string('presentation') !== self::PRESENTATION || \count($fields) !== 1 || $name === null || ($fields[$name]['type'] ?? null) !== CoreFieldType::CHOICE_WITH_PRICE) {
            return null;
        }

        return new self($name, FieldConfig::of($fields[$name]));
    }

    /**
     * What somebody sends, with the numbers of every such group as rows.
     *
     * @param array<string, mixed> $posted per step uuid
     *
     * @return array<string, mixed>
     */
    public static function inAnswers(FormInterface $form, array $posted): array
    {
        foreach ($form->getSteps() as $step) {
            if (\is_array($posted[$step->getUuid()] ?? null)) {
                $posted[$step->getUuid()] = self::inStep($step, $posted[$step->getUuid()]);
            }
        }

        return $posted;
    }

    /**
     * @param array<mixed> $answers
     *
     * @return array<mixed>
     */
    private static function inStep(Step $step, array $answers): array
    {
        foreach ($step->getStepFields() as $stepField) {
            $field = $stepField->getField();
            if (isset($answers[$field->getName()]) && $field->getType() === CoreFieldType::REPEATABLE_GROUP) {
                $answers[$field->getName()] = self::of($field->getConfig())?->rows($answers[$field->getName()]) ?? $answers[$field->getName()];
            }
        }

        return $answers;
    }

    public function question(): FieldConfig
    {
        return $this->question;
    }

    /**
     * What goes on top of something else comes with the first of the others.
     *
     * @return array<mixed> rows as they are, when it are no numbers
     */
    public function rows(mixed $sent): array
    {
        $counts = \is_array($sent) ? $sent[self::KEY] ?? null : null;
        if (! \is_array($counts)) {
            return \is_array($sent) ? $sent : [];
        }
        $isMultiple = $this->question->bool('multiple');
        $rows = array_map(static fn (string $value): array => [$value], $this->wanted($counts, static fn (array $option): bool => ! $isMultiple || ! $option['onTop']));
        $rows = $isMultiple ? $this->withOnTop($rows, $counts) : $rows;

        return array_map(fn (array $values): array => [
            $this->name => $isMultiple ? $values : $values[0],
        ], \array_slice($rows, 0, self::MOST));
    }

    /**
     * @param list<non-empty-list<string>> $rows
     * @param array<mixed>                 $counts
     *
     * @return list<non-empty-list<string>>
     */
    private function withOnTop(array $rows, array $counts): array
    {
        foreach (array_column($this->question->options(), 'value') as $of) {
            foreach ($this->wanted($counts, static fn (array $option): bool => $option['onTop'] && $option['value'] === $of) as $index => $value) {
                $rows[$index] = [...$rows[$index] ?? [], $value];
            }
        }

        return array_values($rows);
    }

    /**
     * @param array<mixed>            $counts
     * @param \Closure(Option): bool $which
     *
     * @return list<string> each value as often as somebody wants it
     */
    private function wanted(array $counts, \Closure $which): array
    {
        return array_merge(...array_map(
            static fn (array $option): array => array_fill(0, max(0, min(self::MOST, WholeNumber::of($counts[$option['value']] ?? null) ?? 0)), $option['value']),
            array_values(array_filter($this->question->options(), $which)),
        ));
    }

    /**
     * The other way around, to show what somebody chose before.
     *
     * @return array<string, int> by value
     */
    public function counts(mixed $rows): array
    {
        $chosen = [];
        foreach (\is_array($rows) ? $rows : [] as $row) {
            $chosen = [...$chosen, ...array_filter((array) (\is_array($row) ? $row[$this->name] ?? [] : []), \is_string(...))];
        }

        return array_count_values($chosen);
    }
}
