<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Input\AdminDay;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePayments;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPayment;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal What the *Mark as paid…* dialog of the inbox can do for an order, and what marking it paid leads to.
 */
#[AsController]
final readonly class OfflinePaymentOptionsAdminController
{
    public const string PATH = '/admin/api/hive/submissions/{uuid}/offline-payment';

    public function __construct(
        private GrantedOrders $orders,
        private OfflinePayments $offlinePayments,
        private InvoiceOnPayment $invoices,
        private SiteClock $clock,
    ) {
    }

    #[Route(self::PATH, name: 'hive_offline_payment_options', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $order = $this->orders->forSubmissionEditor($uuid);

        return new JsonResponse([
            'amount' => $order->getTotal()->minor,
            'open' => $order->getOpenAmount()->minor,
            'payments' => array_map(static fn (ReceivedPayment $payment): array => [
                'id' => $payment->getId(),
                'kind' => $payment->getKind()->value,
                'amount' => $payment->getAmountMinor(),
                'on' => $payment->getReceivedOn()->format(AdminDay::FORMAT),
                'reason' => $payment->getReason(),
            ], Order::of($order)->offlinePayments()->all()),
            'actions' => [
                'receive' => $this->offlinePayments->canReceive($order),
                'settleDifference' => $this->offlinePayments->canSettleDifference($order),
                'payBack' => $this->offlinePayments->canPayBack($order),
                'undo' => $this->offlinePayments->canUndo($order),
            ],
            'currency' => $order->getCurrency(),
            'locale' => $request->getLocale(),
            'placedOn' => $this->clock->dayOf($order->getPlacedAt())->format(AdminDay::FORMAT),
            'today' => $this->clock->today()->format(AdminDay::FORMAT),
            'consequences' => [
                'invoice' => $this->invoices->sends($order),
            ],
        ]);
    }
}
