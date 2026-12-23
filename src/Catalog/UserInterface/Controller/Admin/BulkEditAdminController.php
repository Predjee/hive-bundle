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
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Bulk\Message\StartBulkEditMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;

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
        private readonly ProductListQueryInterface $list,
        private readonly CatalogJobRepositoryInterface $jobs,
        private readonly CatalogAdminWriter $writer,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH . '/count', name: 'hive_catalog_bulk_edits_count', methods: ['GET'])]
    public function count(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT, self::CONTEXT);
        $ids = self::strings($request->query->all('ids'));

        return new JsonResponse([
            'count' => $ids !== [] ? \count($ids) : \count($this->search->ids(ContentLocale::of($request), self::search($request->query->getString('search')), ProductListFilter::fromList($request->query->all('filter')))),
        ]);
    }

    #[Route(self::PATH, name: 'hive_catalog_bulk_edits_start', methods: ['POST'])]
    public function start(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT, self::CONTEXT);
        $payload = $request->toArray();
        $form = \is_array($payload['form'] ?? null) ? $payload['form'] : [];
        $filter = \is_array($payload['filter'] ?? null) ? $payload['filter'] : [];
        $message = new StartBulkEditMessage($form, ContentLocale::of($request), self::strings($payload['ids'] ?? []), ProductListFilter::fromList($filter), self::search($payload['search'] ?? null));
        $job = $this->writer->write($message, CatalogJob::class, $request->getLocale());

        return new JsonResponse($this->data($job, $request->getLocale()), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_bulk_edits_detail', methods: ['GET'])]
    public function detail(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT, self::CONTEXT);

        return new JsonResponse($this->data($this->jobs->get($id) ?? throw new NotFoundHttpException(), $request->getLocale()));
    }

    /**
     * @return array<string, mixed>
     */
    private function data(CatalogJob $job, string $userLocale): array
    {
        $refusals = $job->getRefusals();
        $names = [];
        foreach ($this->list->page($job->getLocale(), 1, CatalogJob::KEPT_REFUSALS, null, new ProductListFilter(), array_column($refusals, 'subject'))['items'] as $row) {
            $names[$row['id']] = $row['name'] ?? $row['sku'] ?? $row['id'];
        }

        return [
            'id' => $job->getId(),
            'status' => $job->getStatus()->value,
            'total' => $job->total(),
            'done' => $job->getPosition(),
            'changed' => $job->getChanged(),
            'refused' => $job->getRefusedCount(),
            'refusals' => array_map(fn (array $refusal): array => [
                'productId' => $refusal['subject'],
                'name' => $names[$refusal['subject']] ?? $refusal['subject'],
                'reason' => $this->translator->trans($refusal['reason'], $refusal['parameters'], 'admin', $userLocale),
            ], $refusals),
        ];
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
