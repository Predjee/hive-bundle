<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\StartBulkEditInput;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Bulk\Message\StartBulkEditMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;
use Yiggle\Hive\Catalog\UserInterface\Admin\ChangesLiveProducts;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

/**
 * *Change products*: how many products a choice reaches, starting the change, and how far it got.
 *
 * @internal
 */
final class BulkEditAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/bulk-edits';

    private const string CONTEXT = CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT;

    public function __construct(
        private readonly ProductListSearch $search,
        private readonly CatalogJobRepositoryInterface $jobs,
        private readonly AdminCommands $commands,
        private readonly CatalogJobReport $report,
    ) {
    }

    #[Route(self::PATH . '/count', name: 'hive_catalog_bulk_edits_count', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function count(Request $request, #[MapQueryString] StartBulkEditInput $scope = new StartBulkEditInput()): JsonResponse
    {
        return new JsonResponse([
            'count' => $scope->ids !== [] ? \count($scope->ids) : \count($this->search->ids(ContentLocale::of($request), $scope->search(), ProductListFilter::fromList($scope->filter))),
        ]);
    }

    #[Route(self::PATH, name: 'hive_catalog_bulk_edits_start', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    #[ChangesLiveProducts]
    public function start(#[MapRequestPayload] StartBulkEditInput $input, Request $request): JsonResponse
    {
        $message = new StartBulkEditMessage($input->form, ContentLocale::of($request), $input->ids, ProductListFilter::fromList($input->filter), $input->search());
        $job = $this->commands->write($message, CatalogJob::class);

        return new JsonResponse($this->report->of($job, $request->getLocale()), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_bulk_edits_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->report->of($this->jobs->get($id) ?? throw new NotFoundHttpException(), $request->getLocale()));
    }
}
