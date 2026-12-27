<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeSeriesRepositoryInterface;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeUsage;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\UserInterface\Http\ExportDownloadInterface;

/**
 * The codes of a series as a file, for whoever hands them out.
 *
 * @internal
 */
final class DiscountCodeSeriesDownloadController extends AbstractController
{
    public function __construct(
        private readonly DiscountCodeSeriesRepositoryInterface $series,
        private readonly DiscountCodeRepositoryInterface $codes,
        private readonly DiscountCodeUsage $usage,
        private readonly ExportDownloadInterface $download,
        private readonly TranslatorInterface $translator,
        private readonly DiscountFormAccess $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/discount-code-series/{id}/download', name: 'hive_discount_code_series_download', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, Request $request): Response
    {
        $series = $this->series->findByUuid($id) ?? throw new NotFoundHttpException();
        $this->formAccess->require($series->getForms(), PermissionTypes::VIEW);
        $locale = $request->getLocale();
        $headers = array_map(fn (string $key): string => $this->trans('yiggle_hive.commerce.discount_series.' . $key, $locale), ['export_code', 'export_used', 'export_used_on']);
        $yes = $this->trans('yiggle_hive.commerce.discount_series.export_yes', $locale);
        $no = $this->trans('yiggle_hive.commerce.discount_series.export_no', $locale);
        $rows = (function () use ($series, $yes, $no, $locale): \Generator {
            foreach ($this->codes->iterateSeries($series->getUuid()) as $code) {
                yield [$code->getCode(), $code->usage()->uses() > 0 ? $yes : $no, $this->usage->usedOn($code, $locale)['label'] ?? null];
            }
        })();

        return $this->download->send('codes', $series->getName(), $series->getUuid(), $headers, $rows);
    }

    private function trans(string $key, ?string $locale = null): string
    {
        return $this->translator->trans($key, [], 'admin', $locale);
    }
}
