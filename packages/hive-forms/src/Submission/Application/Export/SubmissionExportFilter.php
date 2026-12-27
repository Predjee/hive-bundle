<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Period, status and total are applied in the query, answer filters per submission.
 *
 * @internal
 */
final readonly class SubmissionExportFilter
{
    /**
     * @param list<SubmissionStatus> $statuses empty means every status
     * @param list<ExportFieldFilter> $fields all must match
     */
    public function __construct(
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $until = null,
        public array $statuses = [],
        public ?int $minTotalMinor = null,
        public ?int $maxTotalMinor = null,
        public array $fields = [],
    ) {
    }

    /**
     * False when the submission does not match, null when every repeatable group row may stay, or the row indexes that
     * match every row filter.
     *
     * @param array<string, mixed> $data visible answers per step
     * @return list<int>|false|null
     */
    public function matchingRows(ConditionEvaluatorInterface $evaluator, array $data): array|false|null
    {
        $allowed = null;
        foreach ($this->fields as $field) {
            $matching = $this->matching($evaluator, $field, $data);
            if ($matching === false) {
                return false;
            }
            $allowed = self::narrowed($allowed, $matching);
            if ($allowed === []) {
                return false;
            }
        }

        return $allowed;
    }

    /**
     * The rows both let through; null lets every row through.
     *
     * @param list<int>|null $allowed
     * @param list<int>|null $matching
     *
     * @return list<int>|null
     */
    private static function narrowed(?array $allowed, ?array $matching): ?array
    {
        if ($allowed === null || $matching === null) {
            return $allowed ?? $matching;
        }

        return array_values(array_intersect($allowed, $matching));
    }

    /**
     * The rows a row filter lets through; for a filter on the whole submission null when it passes, false when not.
     *
     * @param array<string, mixed> $data
     *
     * @return list<int>|false|null
     */
    private function matching(ConditionEvaluatorInterface $evaluator, ExportFieldFilter $field, array $data): array|false|null
    {
        $set = new ConditionSet('all', [$field->rule]);
        if (! $field->isRowFilter()) {
            return $evaluator->isSatisfied($set, $data) ? null : false;
        }

        return self::matchingRowsOf($evaluator, $set, $data, $data[$field->stepUuid][$field->group] ?? []);
    }

    /**
     * @param array<string, mixed> $data
     * @return list<int>
     */
    private static function matchingRowsOf(ConditionEvaluatorInterface $evaluator, ConditionSet $set, array $data, mixed $rows): array
    {
        $matching = [];
        foreach (\is_array($rows) ? array_values($rows) : [] as $index => $row) {
            $context = [
                ...$data,
                ConditionFieldReference::CURRENT_ROW => \is_array($row) ? $row : [],
            ];
            if ($evaluator->isSatisfied($set, $context)) {
                $matching[] = $index;
            }
        }

        return $matching;
    }
}
