<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ExtraPayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\ExtraPayment\ExtraPaymentKind;
use Yiggle\Hive\Ordering\Application\ExtraPayment\ExtraPaymentsInterface;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal What the *Send back* dialog of an extra payment sends back. The amount is always the payment's own.
 */
#[AsController]
final readonly class ExtraPaymentOptionsAdminController
{
    public const string PATH = '/admin/api/hive/submissions/{uuid}/extra-payments/{paymentId}';

    public function __construct(
        private GrantedOrders $orders,
        private ExtraPaymentsInterface $extraPayments,
    ) {
    }

    #[Route(self::PATH, name: 'hive_extra_payment_options', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, string $paymentId, Request $request): JsonResponse
    {
        $submission = $this->orders->paymentSubmission($uuid);
        $payments = $this->extraPayments->ofSubmissions([$submission->getUuid()])[$submission->getUuid()] ?? [];
        $payment = array_find($payments, static fn ($payment): bool => $payment->getId() === $paymentId) ?? throw new NotFoundHttpException();

        return new JsonResponse([
            'amount' => $payment->getAmountMinor(),
            'currency' => $payment->getCurrency(),
            'locale' => $request->getLocale(),
            'kind' => ExtraPaymentKind::of($submission)->value,
        ]);
    }
}
