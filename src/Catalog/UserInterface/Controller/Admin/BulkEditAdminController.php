<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Bulk\Message\StartBulkEditMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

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
        private readonly CatalogAdminWriter $writer,
        private readonly CatalogJobReport $report,
    ) {
    }

    #[Route(self::PATH . '/count', name: 'hive_catalog_bulk_edits_count', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function count(Request $request): JsonResponse
    {
        $ids = self::strings($request->query->all('ids'));

        return new JsonResponse([
            'count' => $ids !== [] ? \count($ids) : \count($this->search->ids(ContentLocale::of($request), self::search($request->query->getString('search')), ProductListFilter::fromList($request->query->all('filter')))),
        ]);
    }

    #[Route(self::PATH, name: 'hive_catalog_bulk_edits_start', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function start(Request $request): JsonResponse
    {
        $payload = $request->toArray();
        $form = \is_array($payload['form'] ?? null) ? $payload['form'] : [];
        $filter = \is_array($payload['filter'] ?? null) ? $payload['filter'] : [];
        $message = new StartBulkEditMessage($form, ContentLocale::of($request), self::strings($payload['ids'] ?? []), ProductListFilter::fromList($filter), self::search($payload['search'] ?? null));
        $job = $this->writer->write($message, CatalogJob::class, $request->getLocale());

        return new JsonResponse($this->report->of($job, $request->getLocale()), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_bulk_edits_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->report->of($this->jobs->get($id) ?? throw new NotFoundHttpException(), $request->getLocale()));
    }

    private static function search(mixed $search): ?string
    {
        return \is_string($search) && trim($search) !== '' ? trim($search) : null;
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return \is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
