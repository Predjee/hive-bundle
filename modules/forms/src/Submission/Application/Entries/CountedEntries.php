<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Entries;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\Definition\StepDefinition;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Submission\Application\PersonNameFields;
use Yiggle\Hive\Submission\Domain\Answer\Answer;
use Yiggle\Hive\Submission\Domain\Answer\Answers;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class CountedEntries implements CountedEntriesInterface
{
    private const array NUMBERS = [CoreFieldType::QUANTITY_WITH_PRICE, CoreFieldType::INTEGER];

    public function __construct(
        private ConditionEvaluatorInterface $conditions,
    ) {
    }

    #[\Override]
    public function questions(FormInterface $form): array
    {
        $questions = [];
        foreach (array_merge(...array_map(static fn (StepDefinition $step): array => $step->fields, FormDefinition::of($form)->steps)) as $field) {
            if (FieldConfig::of($field->config)->rowFields() !== [] || \in_array($field->type, self::NUMBERS, true)) {
                $questions[$field->name] = trim($field->label) !== '' ? $field->label : $field->name;
            }
        }

        return $questions;
    }

    #[\Override]
    public function of(SubmissionInterface $submission, ?string $question): array
    {
        $data = $submission->getData();
        $visible = $this->conditions->visibleFields($submission->answeredForm(), $data)->filter($data);
        $answers = array_values(array_filter([...Answers::of($submission->getDefinition(), $visible, static fn (): bool => true)], static fn (Answer $answer): bool => $answer->isGiven()));
        $sender = self::sender($answers);
        if ($question === null) {
            return [new CountedEntry($sender, null)];
        }
        $counted = array_find($answers, static fn (Answer $answer): bool => $answer->field->name === $question);

        return $counted === null ? [] : array_map(static fn (CountedEntry $entry): CountedEntry => new CountedEntry($entry->name ?? $sender, $entry->kind), self::entries($counted));
    }

    /**
     * @param list<Answer> $answers
     */
    private static function sender(array $answers): ?string
    {
        $fields = array_map(static fn (Answer $answer): array => [
            'name' => $answer->field->name,
            'type' => $answer->field->type,
            'role' => $answer->field->config['role'] ?? null,
        ], $answers);

        return PersonNameFields::written(array_map(static fn (int $position): mixed => $answers[$position]->value, PersonNameFields::among($fields)));
    }

    /**
     * @return list<CountedEntry>
     */
    private static function entries(Answer $answer): array
    {
        $config = FieldConfig::of($answer->field->config);
        if ($config->rowFields() !== []) {
            $rows = array_values(array_filter(\is_array($answer->value) ? $answer->value : [], \is_array(...)));

            return array_map(static fn (array $row): CountedEntry => self::entry($config->namedRowFields(), $row), $rows);
        }
        $units = \in_array($answer->field->type, self::NUMBERS, true) ? max(0, WholeNumber::of($answer->value) ?? 0) : 0;

        return array_fill(0, $units, new CountedEntry(null, $answer->field->label ?: null));
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @param array<mixed>                        $row
     */
    private static function entry(array $fields, array $row): CountedEntry
    {
        $asked = array_map(static fn (string $name, array $field): array => [
            'name' => $name,
            'type' => \is_string($field['type'] ?? null) ? $field['type'] : '',
            'role' => $field['role'] ?? null,
        ], array_keys($fields), array_values($fields));
        $chosen = array_map(static fn (string $name, array $field): string => self::chosen($field, $row[$name] ?? []), array_keys($fields), array_values($fields));

        return new CountedEntry(
            PersonNameFields::written(array_map(static fn (int $position): mixed => $row[$asked[$position]['name']] ?? null, PersonNameFields::among($asked))),
            Joined::with(', ', $chosen) ?: null,
        );
    }

    /**
     * @param array<string, mixed> $field
     */
    private static function chosen(array $field, mixed $answer): string
    {
        $values = array_map(strval(...), array_filter((array) $answer, \is_scalar(...)));
        $options = array_filter(FieldConfig::of($field)->options(), static fn (array $option): bool => \in_array($option['value'], $values, true));

        return implode(', ', array_column($options, 'label'));
    }
}
