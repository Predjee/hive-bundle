<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Report;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Report\CurrencySales;
use Yiggle\Hive\Ordering\Application\Report\RateTotals;
use Yiggle\Hive\Ordering\Application\Report\SalesReport;
use Yiggle\Hive\Ordering\Application\Report\SalesRows;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * What was sold in a period and the VAT on it.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(OrderingAdminKeys::SALES_REPORT_SECURITY_CONTEXT, PermissionTypes::VIEW)]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class SalesReportAdminController
{
    public function __construct(
        private SalesReport $report,
        private SalesQuestions $questions,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.keep_years')]
        private int $keepYears,
    ) {
    }

    #[Route('/admin/api/hive/sales-report', name: 'hive_sales_report', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $question = $this->questions->from($request);
        $locale = $request->getLocale();

        return new JsonResponse([
            'from' => $question->period->from,
            'until' => $question->period->until,
            'basis' => $question->basis->value,
            'sales' => array_map(static fn (CurrencySales $sales): array => [
                'currency' => $sales->currency,
                'rates' => array_map(static fn (RateTotals $rate): array => self::rate($rate, $locale), $sales->rates()),
            ] + $sales->totals(), $this->report->of($question)),
            'hidesForms' => $question->hiddenForms !== [],
            'keepYears' => $this->keepYears,
        ]);
    }

    /**
     * @return array{key: string, place: ?string, scheme: string, percentage: ?string, net: int, tax: int, gross: int}
     */
    private static function rate(RateTotals $rate, string $locale): array
    {
        return [
            'key' => $rate->key(),
            'place' => SalesRows::place($rate->jurisdiction, $locale),
            'scheme' => $rate->scheme->value ?? 'none',
            'percentage' => $rate->ratePpm === null ? null : TaxDecision::percentageOf($rate->ratePpm),
            'net' => $rate->net(),
            'tax' => $rate->tax(),
            'gross' => $rate->gross(),
        ];
    }
}
