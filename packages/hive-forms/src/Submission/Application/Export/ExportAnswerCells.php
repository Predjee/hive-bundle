<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Condition\VisibilityMap;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptGroup;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;
use Yiggle\Hive\Submission\Domain\Answer\Answer;
use Yiggle\Hive\Submission\Domain\Answer\Answers;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Upload\Application\Download\FileDownloadUrlGeneratorInterface;

/**
 * The export's answer columns: one per question any exported submission was asked, and per submission its cells.
 *
 * @internal
 */
final readonly class ExportAnswerCells
{
    private const string DOMAIN = 'yiggle_hive';

    private ExportFieldCells $fieldCells;

    public function __construct(
        FieldValueMapper $fieldValueMapper,
        TranslatorInterface $translator,
        private FieldTypeRegistryInterface $fieldTypes,
        ?FileDownloadUrlGeneratorInterface $downloads = null,
    ) {
        $trans = static fn (string $id): string => $translator->trans(self::DOMAIN . '.' . $id, [], self::DOMAIN);
        $this->fieldCells = new ExportFieldCells($fieldValueMapper, $translator, $trans, $downloads);
    }

    /**
     * @param list<FormDefinition> $answeredAgainst newest first
     * @param list<string>         $taken           the names of the other columns
     */
    public function questions(FormInterface $form, array $answeredAgainst, array $taken = []): ExportQuestions
    {
        return ExportQuestions::of([FormDefinition::of($form), ...$answeredAgainst], $this->fieldTypes->takesAnswers(...), $taken);
    }

    /**
     * @return list<string>
     */
    public function headers(ExportQuestions $questions, bool $costsMoney): array
    {
        $headers = [];
        foreach ($questions->all() as [, $field]) {
            array_push($headers, ...$this->fieldCells->columns($field, $costsMoney));
        }

        return $headers;
    }

    /**
     * A question the submission's definition lacks, or one the person never saw, stays empty.
     *
     * @param array<string, mixed> $data the visible answers by step
     * @return array{array<string, string|\DateTimeImmutable|ExportAmount>, array<int, array<string, string|ExportAmount>>} the cells and the rows of the repeatable groups
     */
    public function of(ExportQuestions $questions, SubmissionInterface $submission, VisibilityMap $visibility, array $data, ?ReceiptInterface $receipt, bool $costsMoney): array
    {
        $answers = $this->answersByField($submission, $data);

        // Only a group answer with prices reads the currency; a submission without payment has none.
        $currency = null;
        $cells = [];
        $groupRows = [];
        foreach ($questions->all() as [, $column]) {
            $answer = $answers[$column->uuid] ?? null;
            if ($answer === null || ! $visibility->isVisible($answer->stepUuid, $answer->field->name)) {
                $cells = [...$cells, ...$this->fieldCells->hidden($column, $costsMoney)];
                continue;
            }
            if (! ExportFieldCells::isGroupAnswer($answer)) {
                $cells = [...$cells, ...$this->fieldCells->answer($column, $answer, $submission)];
                continue;
            }
            $prices = $receipt === null ? null : self::group($receipt, $answer->field->name);
            $currency ??= Currency::of($receipt?->getCurrency() ?? $submission->getCurrency());
            $groupRows = array_replace_recursive($groupRows, $this->fieldCells->groupRows($column, $answer->field, $answer->value, $prices, $currency));
        }

        return [$cells, $groupRows];
    }

    private static function group(ReceiptInterface $receipt, string $key): ?ReceiptGroup
    {
        foreach ($receipt->getGroupedLines() as $group) {
            if ($group->key === $key) {
                return $group;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, Answer> by field uuid
     */
    private function answersByField(SubmissionInterface $submission, array $data): array
    {
        $answers = [];
        foreach (Answers::of($submission->getDefinition(), $data, $this->fieldTypes->takesAnswers(...)) as $answer) {
            $answers[$answer->field->uuid] = $answer;
        }

        return $answers;
    }
}
