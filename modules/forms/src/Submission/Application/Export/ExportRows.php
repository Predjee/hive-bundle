<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The header and the rows of an export, read batch by batch so a large form never sits in memory at once.
 *
 * @internal
 */
final readonly class ExportRows
{
    public function __construct(
        private SubmissionExportSourceInterface $submissions,
        private SubmissionCsvExporter $exporter,
    ) {
    }

    /**
     * @return array{list<string>, \Generator<list<mixed>>} the headers, and each row in their order
     */
    public function of(FormInterface $form, SubmissionExportFilter $filter): array
    {
        $questions = $this->exporter->questions($form, $this->submissions->definitionsForExport($form->getUuid(), $filter));
        $headers = $this->exporter->buildHeaders($form, $questions);
        $rows = (function () use ($form, $filter, $headers, $questions): \Generator {
            foreach ($this->submissions->batchesForExport($form->getUuid(), $filter) as $batch) {
                foreach ($this->exporter->exportBatch($form, $batch, $filter, $questions) as $row) {
                    yield array_map(static fn (string $header): mixed => $row[$header] ?? '', $headers);
                }
            }
        })();

        return [$headers, $rows];
    }
}
