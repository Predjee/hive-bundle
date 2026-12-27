<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Discount\Application\Admin\DiscountListCriteria;
use Yiggle\Hive\Discount\Application\Admin\DiscountListQueryInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountListView;
use Yiggle\Hive\Discount\Application\Admin\Message\RemoveDiscountCodeMessage;
use Yiggle\Hive\Discount\Application\Admin\Message\RemoveDiscountCodeSeriesMessage;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * @internal The one admin list of single discount codes and code series, a page of the chosen view with the count
 *           of every view. Each kind keeps its own endpoints for its details; this one lists both, tells the admin
 *           which kind an id is, and removes either. Guarded
 *           like the others: payment view or edit, and the same permission on every form a discount is limited to.
 */
final class DiscountAdminController extends AbstractController
{
    public function __construct(
        private readonly DiscountListQueryInterface $discounts,
        private readonly DiscountListRows $rows,
        private readonly AdminCommands $commands,
        private readonly DiscountFormAccess $formAccess,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('/admin/api/hive/discounts', name: 'hive_discounts_list', methods: ['GET'])]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $view = DiscountListView::fromQuery($list->chip);
        $now = $this->clock->now();
        $result = $this->discounts->findPage($list->page(), $list->limit(), new DiscountListCriteria(
            $now,
            $list->search(),
            $this->formAccess->deniedForms(PermissionTypes::VIEW),
            $view->standing(),
        ));
        return ListAnswer::page(DiscountAdminKeys::RESOURCE_KEY_DISCOUNTS, $this->rows->of($result['items'], $now, $request->getLocale()), $result['total'], $list, [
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

        $this->commands->send($message);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function find(string $id, string $permission): DiscountCode|DiscountCodeSeries
    {
        $discount = $this->discounts->find($id) ?? throw new NotFoundHttpException();
        $this->formAccess->require($discount->getForms(), $permission);

        return $discount;
    }
}
