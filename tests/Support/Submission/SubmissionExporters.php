<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Submission;

use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Condition\ConditionEvaluator;
use Yiggle\Hive\Form\Application\FieldType\FieldTypeRegistry;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Submission\Application\Export\ExportAnswerCells;
use Yiggle\Hive\Submission\Application\Export\ExportSummaryCells;
use Yiggle\Hive\Submission\Application\Export\SubmissionCsvExporter;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportColumnsInterface;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;
use Yiggle\Hive\Submission\Application\Receipt\SubmissionReceipts;
use Yiggle\Hive\Upload\Application\Download\FileDownloadUrlGeneratorInterface;

final class SubmissionExporters
{
    /**
     * @param iterable<SubmissionExportColumnsInterface> $columns
     */
    public static function of(
        SubmissionReceipts $receipts,
        FieldValueMapper $values,
        TranslatorInterface $translator,
        FormPaymentProfileInterface $payments = new NoPaymentProfile(),
        ?FileDownloadUrlGeneratorInterface $downloads = null,
        iterable $columns = [],
    ): SubmissionCsvExporter {
        return new SubmissionCsvExporter(
            $receipts,
            new ConditionEvaluator(),
            new ExportSummaryCells($translator, $payments),
            new ExportAnswerCells($values, $translator, new FieldTypeRegistry(new ServiceLocator([])), $downloads),
            $payments,
            $columns,
        );
    }
}
