<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Report;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Report\SalesRows;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\UserInterface\Http\ExportDownloadInterface;

/**
 * Every order and refund behind the report, as a file for the books.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(OrderingAdminKeys::SALES_REPORT_SECURITY_CONTEXT, PermissionTypes::VIEW)]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class SalesReportExportController
{
    public function __construct(
        private SalesRows $rows,
        private SalesQuestions $questions,
        private ExportDownloadInterface $download,
    ) {
    }

    #[Route('/admin/api/hive/sales-report/orders.{format}', name: 'hive_sales_report_export', requirements: [
        'format' => 'csv|xlsx',
    ], methods: ['GET'])]
    public function __invoke(string $format, Request $request): Response
    {
        $question = $this->questions->from($request);
        $locale = $request->getLocale();
        $period = $question->period->from . ' ' . $question->period->until;

        return $this->download->send('sales', $period, 'orders', $this->rows->headers($locale), $this->rows->of($question, $locale), $format === 'xlsx');
    }
}
