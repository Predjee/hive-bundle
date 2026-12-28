<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Refund;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Ordering\Application\Refund\RefundableLines;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal The amount a selection would refund, without side effects. The browser never sends an amount.
 */
#[AsController]
final readonly class RefundPreviewAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private OrderRefunds $orderRefunds,
        private RefundableLines $lines,
        private AdminAnswers $answers,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}/refund/preview', name: 'hive_refund_preview', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $order = $this->orders->forPaymentEditor($uuid);
        $quantities = RefundQuantities::from($request->query->all()['quantities'] ?? null);
        $locale = $request->getLocale();

        try {
            $plan = $this->orderRefunds->preview($order, $quantities === null ? null : $this->lines->selection($order, $quantities));
        } catch (RefundNotPossible $exception) {
            return $this->answers->refused($exception->getMessage(), $locale);
        }

        return new JsonResponse([
            'amount' => $plan->amount->minor,
            'currency' => $plan->amount->currency,
            'locale' => $locale,
            'sentence' => $this->answers->trans($this->orderRefunds->isByHand($order) ? 'yiggle_hive.commerce.refund.dialog.by_hand_sentence' : 'yiggle_hive.commerce.refund.dialog.amount_sentence', [
                '%amount%' => $this->answers->amount($plan->amount->minor, $plan->amount->currency, $locale),
            ], $locale),
            'completesOrder' => $plan->completesOrder,
        ]);
    }
}
