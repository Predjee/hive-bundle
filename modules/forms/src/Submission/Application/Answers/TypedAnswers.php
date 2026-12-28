<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Answers;

use Yiggle\Hive\Form\Domain\Definition\FieldDefinition;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\Domain\Answer\Answer;
use Yiggle\Hive\Submission\Domain\Answer\Answers;
use Yiggle\Hive\Submission\Domain\Model\AnswerNotCorrected;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What an editor can put right in a submission: what was typed. What was chosen or paid for stays, as places and money follow from it.
 *
 * @internal
 */
final readonly class TypedAnswers
{
    /**
     * @param list<TypedAnswer> $answers
     * @param bool              $leavesOut whether an answer is not among them, as the order has it too
     */
    private function __construct(
        public array $answers,
        public bool $leavesOut = false,
    ) {
    }

    public static function of(SubmissionInterface $submission): self
    {
        $data = $submission->getData();
        if ($data === []) {
            return new self([]);
        }
        $given = [...Answers::of($submission->getDefinition(), $data, static fn (): bool => true)];
        // An order has its own address and invoice, so changing the answer alone would only look like it.
        $own = $submission->getTotalAmountMinor() === null ? $given : array_values(array_filter($given, static fn (Answer $answer): bool => ! self::isOfOrder($answer)));

        return new self(array_merge(...array_map(self::typed(...), $own)), \count($own) < \count($given));
    }

    /**
     * @param array<mixed> $entered by key; what is not in it stays
     *
     * @return array<string, mixed> every answer of the submission, corrected
     *
     * @throws AnswerNotCorrected
     */
    public function correct(SubmissionInterface $submission, array $entered): array
    {
        $data = $submission->getData();
        foreach ($this->answers as $answer) {
            $text = $entered[$answer->key()] ?? null;
            if (\is_string($text) && trim($text) !== $answer->value) {
                $data = self::put($data, $answer->path, $answer->corrected($text));
            }
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    private static function isOfOrder(Answer $answer): bool
    {
        return FieldRole::fromConfig($answer->field->config['role'] ?? null)?->isForPayments() === true;
    }

    /**
     * @return list<TypedAnswer>
     */
    private static function typed(Answer $answer): array
    {
        $field = $answer->field;
        if ($field->type === CoreFieldType::REPEATABLE_GROUP) {
            $rows = array_filter(\is_array($answer->value) ? $answer->value : [], is_array(...));

            return array_merge(...array_map(static fn (int|string $number, array $row): array => self::row($answer, $number, $row), array_keys($rows), $rows));
        }
        // A question that was not shown was not asked.
        if (! \in_array($field->type, TypedAnswer::TYPES, true) || ($field->conditions !== null && ! $answer->isGiven())) {
            return [];
        }

        return [new TypedAnswer([$answer->stepUuid, $field->name], $field->label, $field->type, $field->required, self::text($answer->value))];
    }

    /**
     * @param array<mixed> $row
     *
     * @return list<TypedAnswer>
     */
    private static function row(Answer $group, int|string $number, array $row): array
    {
        $typed = [];
        foreach (self::rowFields($group->field) as $name => $field) {
            $value = self::text($row[$name] ?? null);
            if ($value !== '' || ($field['conditions'] ?? null) === null) {
                $typed[] = new TypedAnswer([$group->stepUuid, $group->field->name, $number, $name], \sprintf('%s %d · %s', $group->field->label, (int) $number + 1, self::text($field['label'] ?? $name)), self::text($field['type'] ?? null), ($field['required'] ?? false) === true, $value);
            }
        }

        return $typed;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function rowFields(FieldDefinition $group): array
    {
        return array_filter(FieldConfig::of($group->config)->namedRowFields(), static fn (array $field): bool => \in_array($field['type'] ?? null, TypedAnswer::TYPES, true));
    }

    /**
     * @param array<mixed>               $data
     * @param non-empty-list<string|int> $path
     *
     * @return array<mixed>
     */
    private static function put(array $data, array $path, ?string $value): array
    {
        $key = array_shift($path);
        $inside = $data[$key] ?? null;
        $data[$key] = $path === [] ? $value : self::put(\is_array($inside) ? $inside : [], $path, $value);

        return $data;
    }

    private static function text(mixed $value): string
    {
        return \is_scalar($value) ? (string) $value : '';
    }
}
