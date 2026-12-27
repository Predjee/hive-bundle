<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Warehouse\Application\Admin\WarehouseAdminKeys;
use Yiggle\Hive\Warehouse\Application\Overview\WarehouseSheet;
use Yiggle\Hive\Warehouse\Application\Places\Code128;
use Yiggle\Hive\Warehouse\Domain\Repository\PlaceRepositoryInterface;

/**
 * What lies where, by place or by product.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(WarehouseAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class WarehouseAdminController
{
    private const int MOST_LABELS = 500;

    public function __construct(
        private WarehouseSheet $sheet,
        private PlaceRepositoryInterface $places,
        private Environment $twig,
    ) {
    }

    #[Route('/admin/api/hive/warehouse', name: 'hive_warehouse', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        return new JsonResponse($this->sheet->search($request->query->getString('search'), $request->query->getInt('page', 1), $request->getLocale()));
    }

    #[Route('/admin/api/hive/warehouse/products/{itemId}', name: 'hive_warehouse_product', methods: ['GET'])]
    public function product(string $itemId, Request $request): JsonResponse
    {
        return new JsonResponse($this->sheet->product($itemId, $request->getLocale()) ?? throw new NotFoundHttpException());
    }

    /**
     * Stickers for the shelves, of the places the search finds.
     */
    #[Route('/admin/api/hive/warehouse/labels', name: 'hive_warehouse_labels', methods: ['GET'], priority: 1)]
    public function labels(Request $request): Response
    {
        $code = trim($request->query->getString('search'));
        [$places] = $this->places->page($code === '' ? null : $code, 1, self::MOST_LABELS);

        return new Response($this->twig->render('@YiggleHive/warehouse/place_labels.html.twig', [
            'locale' => $request->getLocale(),
            'labels' => array_map(static fn (\Yiggle\Hive\Warehouse\Domain\Model\Place $place): array => [
                'code' => $place->getCode(),
                'bars' => Code128::bars($place->getCode()),
            ], $places),
        ]));
    }
}
