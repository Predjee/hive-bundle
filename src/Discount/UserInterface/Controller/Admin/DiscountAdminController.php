<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Discount\Application\Admin\DiscountCodeNotFound;
use Yiggle\Hive\Discount\Application\Admin\DiscountCodeSeriesNotFound;
use Yiggle\Hive\Discount\Application\Admin\DiscountListCriteria;
use Yiggle\Hive\Discount\Application\Admin\DiscountListQueryInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountListView;
use Yiggle\Hive\Discount\Application\Admin\Message\RemoveDiscountCodeMessage;
use Yiggle\Hive\Discount\Application\Admin\Message\RemoveDiscountCodeSeriesMessage;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * @internal The one admin list of single discount codes and code series, a page of the chosen view with the count
 *           of every view. Each kind keeps its own endpoints for its details; this one lists both, tells the admin
 *           which kind an id is, and removes either. Guarded
 *           like the others: payment view or edit, and the same permission on every form a discount is limited to.
 */
final class DiscountAdminController extends AbstractController
{
    use HandlesSynchronously;

    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    public function __construct(
        private readonly DiscountListQueryInterface $discounts,
        private readonly DiscountListRows $rows,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
        private readonly DiscountFormAccess $formAccess,
        private readonly ClockInterface $clock,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/discounts', name: 'hive_discounts_list', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $search = trim($request->query->getString('search'));
        $view = DiscountListView::fromQuery($request->query->getString('chip'));
        $now = $this->clock->now();
        $result = $this->discounts->findPage($page, $limit, new DiscountListCriteria(
            $now,
            $search !== '' ? $search : null,
            $this->formAccess->deniedForms(PermissionTypes::VIEW),
            $view->standing(),
        ));
        return new JsonResponse([
            '_embedded' => [
                DiscountAdminKeys::RESOURCE_KEY_DISCOUNTS => $this->rows->of($result['items'], $now, $request->getLocale()),
            ],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / $limit)),
            'limit' => $limit,
            'counts' => $this->rows->counts($result['standings'], $request->getLocale()),
        ]);
    }

    #[Route('/admin/api/hive/discounts/{id}', name: 'hive_discounts_detail', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id): JsonResponse
    {
        $discount = $this->find($id, PermissionTypes::VIEW);

        return new JsonResponse([
            'id' => $discount->getUuid(),
            'kind' => $discount instanceof DiscountCode ? DiscountListRows::KIND_CODE : DiscountListRows::KIND_SERIES,
        ]);
    }

    #[Route('/admin/api/hive/discounts/{id}', name: 'hive_discounts_delete', methods: ['DELETE'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $discount = $this->find($id, PermissionTypes::EDIT);
        $message = $discount instanceof DiscountCode
            ? new RemoveDiscountCodeMessage($id)
            : new RemoveDiscountCodeSeriesMessage($id);

        try {
            $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
        } catch (DiscountCodeNotFound|DiscountCodeSeriesNotFound) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function find(string $id, string $permission): DiscountCode|DiscountCodeSeries
    {
        $discount = $this->discounts->find($id) ?? throw new NotFoundHttpException();
        $this->formAccess->require($discount->getForms(), $permission);

        return $discount;
    }
}
