<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin\Transfer;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\StartImportInput;
use Yiggle\Hive\Catalog\Application\Transfer\Message\StartImportMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\UserInterface\Controller\Admin\CatalogAdminWriter;
use Yiggle\Hive\Catalog\UserInterface\Controller\Admin\CatalogJobReport;
use Yiggle\Hive\Catalog\UserInterface\Controller\Admin\ContentLocale;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal Starts an import, or a trial run of it, as a job.
 */
#[AsController]
final readonly class StartCatalogImportAdminController
{
    public function __construct(
        private CatalogAdminWriter $writer,
        private CatalogJobReport $report,
    ) {
    }

    #[Route(TransferFormats::PATH . 'imports/{upload}', name: 'hive_catalog_imports_start', methods: ['POST'])]
    #[RequiresPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $upload, #[MapRequestPayload] StartImportInput $input, Request $request): JsonResponse
    {
        $message = new StartImportMessage($upload, $input->format, $input->mapping, $input->trial, ContentLocale::of($request));
        $job = $this->writer->write($message, CatalogJob::class);

        return new JsonResponse($this->report->of($job, $request->getLocale()), Response::HTTP_CREATED);
    }
}
