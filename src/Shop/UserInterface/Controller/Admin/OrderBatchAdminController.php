<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Input\BatchInput;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shop\Application\Admin\Order\MoveOrderMessage;
use Yiggle\Hive\Shop\Application\Admin\Order\ShipOrderMessage;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The parcels of today in one go: what has to be sent is sent, and what is picked up is ready. An order that is no longer open is passed
 * over and counted.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class OrderBatchAdminController
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private FulfilmentRepositoryInterface $fulfilments,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
        private LabelledParcelsInterface $labels,
    ) {
    }

    #[Route('/admin/api/hive/shop/order-batches/handed-over', name: 'hive_shop_order_batch', methods: ['POST'])]
    public function __invoke(#[MapRequestPayload] BatchInput $batch, Request $request): JsonResponse
    {
        $tellCustomer = $request->getPayload()->getBoolean('tellCustomer');
        $withLabels = $request->getPayload()->getBoolean('labels');
        $done = \count(array_filter($batch->ids, fn (string $uuid): bool => $this->handOver($uuid, $tellCustomer, $withLabels)));
        $refused = \count($batch->ids) - $done;

        return new JsonResponse([
            'done' => $done,
            'refused' => $refused,
            'message' => $this->translator->trans('yiggle_hive.shop.orders.batch.' . ($refused === 0 ? 'done' : 'partly'), [
                '{count}' => $done,
                '{refused}' => $refused,
            ], 'admin', $request->getLocale()),
        ]);
    }

    private function handOver(string $uuid, bool $tellCustomer, bool $withLabels): bool
    {
        try {
            $this->submissions->get($uuid, PermissionTypes::EDIT);
            $fulfilment = $this->fulfilments->ofSubmission($uuid);
            if ($fulfilment?->getState() !== FulfilmentState::Open) {
                return false;
            }
            $orderId = $fulfilment->getOrderId();
            $this->commands->send($withLabels && $this->labels->services([$orderId]) !== []
                ? new ShipOrderMessage($orderId, null, true, $tellCustomer)
                : new MoveOrderMessage($uuid, FulfilmentState::Open->next($fulfilment->getWay())[0], null, $tellCustomer));

            return true;
        } catch (MissingRecordInterface|FulfilmentNotPossible|ShippingFailed) {
            return false;
        }
    }
}
