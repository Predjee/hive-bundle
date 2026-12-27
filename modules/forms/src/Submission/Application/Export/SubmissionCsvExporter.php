<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Submission\Application\Receipt\SubmissionReceipts;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * One row per submission, or per row of its repeatable groups.
 *
 * @internal
 */
final readonly class SubmissionCsvExporter
{
    /**
     * @param iterable<SubmissionExportColumnsInterface> $columns
     */
    public function __construct(
        private SubmissionReceipts $receipts,
        private ConditionEvaluatorInterface $conditionEvaluator,
        private ExportSummaryCells $summaryCells,
        private ExportAnswerCells $answerCells,
        private FormPaymentProfileInterface $payments = new NoPaymentProfile(),
        #[AutowireIterator(SubmissionExportColumnsInterface::class)]
        private iterable $columns = [],
    ) {
    }

    /**
     * @param list<FormDefinition> $answeredAgainst newest first
     */
    public function questions(FormInterface $form, array $answeredAgainst): ExportQuestions
    {
        return $this->answerCells->questions($form, $answeredAgainst, $this->fixedHeaders($form));
    }

    /**
     * @return list<string>
     */
    public function buildHeaders(FormInterface $form, ?ExportQuestions $questions = null): array
    {
        return [...$this->fixedHeaders($form), ...$this->answerCells->headers($questions ?? $this->questions($form, []), $this->payments->costsMoney($form))];
    }

    /**
     * @return list<string>
     */
    private function fixedHeaders(FormInterface $form): array
    {
        $headers = $this->summaryCells->headers($form);
        foreach ($this->columns as $columns) {
            array_push($headers, ...$columns->headers($form));
        }

        return $headers;
    }

    /**
     * For paid (or payment-free) submissions only.
     *
     * @return array<int, array<string, string>>
     */
    public function rowsForSubmission(FormInterface $form, SubmissionInterface $submission): array
    {
        if ($this->payments->collectsPayment($form) && $submission->getStatus() !== SubmissionStatus::Completed) {
            return [];
        }

        $notation = CsvNotation::of(\Locale::getDefault());

        return array_map(
            static fn (array $row): array => array_map(static fn (string|\DateTimeImmutable|ExportAmount $cell): string => self::formatCell($cell, $notation), $row),
            $this->exportRows($form, $submission, new SubmissionExportFilter()),
        );
    }

    /**
     * Dates and amounts stay values. No rows when an answer filter does not match; filters on repeatable group fields
     * keep only the matching rows of that group.
     *
     * @return array<int, array<string, string|\DateTimeImmutable|ExportAmount>>
     */
    public function exportRows(FormInterface $form, SubmissionInterface $submission, SubmissionExportFilter $filter): array
    {
        return iterator_to_array($this->exportBatch($form, [$submission], $filter, $this->questions($form, [$submission->getDefinition()])), false);
    }

    /**
     * Extra columns are looked up once for the whole batch.
     *
     * @param list<SubmissionInterface> $submissions
     * @return \Generator<int, array<string, string|\DateTimeImmutable|ExportAmount>>
     */
    public function exportBatch(FormInterface $form, array $submissions, SubmissionExportFilter $filter, ExportQuestions $questions): \Generator
    {
        $extraCells = [];
        foreach ($this->columns as $columns) {
            foreach ($columns->cells($form, $submissions) as $uuid => $cells) {
                $extraCells[$uuid] = [...$extraCells[$uuid] ?? [], ...$cells];
            }
        }

        $storedReceipts = $this->payments->costsMoney($form) ? $this->receipts->storedOf($submissions) : [];

        foreach ($submissions as $submission) {
            yield from $this->rowsOf($form, $submission, $filter, $questions, $extraCells[$submission->getUuid()] ?? [], $storedReceipts);
        }
    }

    public static function formatCell(string|\DateTimeImmutable|ExportAmount $value, CsvNotation $notation): string
    {
        return match (true) {
            $value instanceof \DateTimeImmutable => $value->format('Y-m-d H:i'),
            $value instanceof ExportAmount => $value->format($notation->decimalPoint),
            default => $value,
        };
    }

    /**
     * The answers are repeated on each row of a repeatable group.
     *
     * @param array<string, string> $extraCells
     * @param array<string, ReceiptInterface> $storedReceipts
     * @return array<int, array<string, string|\DateTimeImmutable|ExportAmount>>
     */
    private function rowsOf(FormInterface $form, SubmissionInterface $submission, SubmissionExportFilter $filter, ExportQuestions $questions, array $extraCells, array $storedReceipts): array
    {
        $costsMoney = $this->payments->costsMoney($form);
        $visibility = $this->conditionEvaluator->visibleFields($submission->answeredForm($form), $submission->getData());
        $data = $visibility->filter($submission->getData());

        $allowedRows = $filter->matchingRows($this->conditionEvaluator, $data);
        if ($allowedRows === false) {
            return [];
        }

        $receipt = $costsMoney ? $this->receipts->of($submission, $data, $storedReceipts) : null;
        [$answers, $groupRows] = $this->answerCells->of($questions, $submission, $visibility, $data, $receipt, $costsMoney);
        $row = [...$this->summaryCells->of($form, $submission, $receipt), ...$extraCells, ...$answers];

        if ($allowedRows !== null) {
            $groupRows = array_intersect_key($groupRows, array_flip($allowedRows));
            if ($groupRows === []) {
                return [];
            }
        }

        return $groupRows === []
            ? [$row]
            : array_map(static fn (array $groupRow): array => array_merge($row, $groupRow), $groupRows);
    }
}
