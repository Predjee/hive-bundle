<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Refund;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundableLines;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;

/**
 * @internal What the refund dialog of the inbox can refund, and what a refund leads to.
 */
#[AsController]
final readonly class RefundOptionsAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private RefundableLines $lines,
        private AdminAnswers $answers,
        private ?SubmissionHoldsInterface $reservations = null,
        private ?OrderDocumentsInterface $documents = null,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}/refund', name: 'hive_refund_options', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $order = $this->orders->forPaymentEditor($uuid);
        $mail = $order->getSubmission()->getForm()->getMailSettings()->getStatusMail(StatusMailType::PaymentRefunded);
        $rows = $this->lines->rows($order);

        return new JsonResponse([
            'currency' => $order->getCurrency(),
            'locale' => $request->getLocale(),
            'lines' => array_map(fn (array $row): array => [
                'key' => $row['position'],
                'label' => $row['label'],
                'quantity' => $row['quantity'],
                'left' => $row['left'],
                'paid' => $this->answers->amount($row['paidMinor'], $order->getCurrency(), $request->getLocale()),
            ], $rows),
            'split' => array_any($rows, static fn (array $row): bool => $row['isSplit'] && $row['left'] > 0),
            'consequences' => [
                'creditNote' => $this->documents?->hasInvoice($order) === true,
                'mail' => $mail->enabled,
            ],
            // Places the submission holds that the dialog may give to someone else; 0 hides that choice.
            'places' => $this->reservations?->heldPlaces($order->getSubmission()) ?? 0,
            'order' => $this->reservations?->isOrderOfItems($order->getSubmission()) === true,
        ]);
    }
}
