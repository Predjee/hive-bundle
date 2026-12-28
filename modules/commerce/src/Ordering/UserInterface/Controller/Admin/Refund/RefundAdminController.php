<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Refund;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Input\RefundInput;
use Yiggle\Hive\Ordering\Application\Admin\Message\RefundOrderMessage;
use Yiggle\Hive\Ordering\Application\Refund\RefundableLines;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;

/**
 * @internal The refund itself, as a message over `sulu_message_bus`. The amount is always worked out from the selected
 *           rows; the browser never sends one.
 */
#[AsController]
final readonly class RefundAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private RefundableLines $lines,
        private AdminAnswers $answers,
        private AdminCommands $commands,
        private ?SubmissionHoldsInterface $reservations = null,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}/refund', name: 'hive_refund', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, #[MapRequestPayload] RefundInput $input, Request $request): JsonResponse
    {
        $order = $this->orders->forPaymentEditor($uuid);
        $key = $input->idempotencyKey;
        $quantities = $input->quantities();
        $releasePlaces = $input->releasePlaces;
        $selection = $quantities === null ? null : $this->lines->selection($order, $quantities);
        $releasePlaces = $releasePlaces && ($this->reservations?->heldPlaces($order->getSubmission()) ?? 0) > 0;

        $refund = $this->commands->write(new RefundOrderMessage($uuid, $key, $selection, $releasePlaces), Refund::class);

        return $this->done($refund, $request->getLocale());
    }

    private static function outcome(Refund $refund): string
    {
        return match (true) {
            $refund->getStatus() !== RefundStatus::Refunded => 'yiggle_hive.commerce.refund.dialog.on_its_way',
            $refund->getPayment() === null => 'yiggle_hive.commerce.refund.dialog.done_by_hand',
            default => 'yiggle_hive.commerce.refund.dialog.done',
        };
    }

    private function done(Refund $refund, string $locale): JsonResponse
    {
        return new JsonResponse([
            'status' => $refund->getStatus()->value,
            'message' => $this->answers->trans(self::outcome($refund), [
                '%amount%' => $this->answers->amount($refund->getAmountMinor(), $refund->getAmount()->currency, $locale),
            ], $locale),
        ]);
    }
}
