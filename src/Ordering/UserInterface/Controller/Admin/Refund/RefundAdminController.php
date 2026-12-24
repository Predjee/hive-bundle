<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Refund;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\RefundOrderMessage;
use Yiggle\Hive\Ordering\Application\Refund\RefundableLines;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;

/**
 * @internal The refund itself, as a message over `sulu_message_bus`. The amount is always worked out from the selected
 *           rows; the browser never sends one.
 */
#[AsController]
final class RefundAdminController
{
    use HandlesSynchronously;

    public const string KEY_PATTERN = '/^[A-Za-z0-9-]{1,64}$/';

    public function __construct(
        private readonly GrantedOrders $orders,
        private readonly RefundableLines $lines,
        private readonly AdminAnswers $answers,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
        private readonly ?SubmissionReservations $reservations = null,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/submissions/{uuid}/refund', name: 'hive_refund', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $order = $this->orders->forPaymentEditor($uuid);
        $payload = $request->toArray();
        $key = $payload['idempotencyKey'] ?? null;
        if (! \is_string($key) || preg_match(self::KEY_PATTERN, $key) !== 1) {
            return AdminAnswers::badRequest('A refund needs an idempotency key of letters, digits and dashes.');
        }
        $quantities = RefundQuantities::from($payload['quantities'] ?? null);
        $releasePlaces = $payload['releasePlaces'] ?? false;
        if (! \is_bool($releasePlaces)) {
            return AdminAnswers::badRequest('releasePlaces must be true or false.');
        }
        $selection = $quantities === null ? null : $this->lines->selection($order, $quantities);
        $releasePlaces = $releasePlaces && ($this->reservations?->heldPlaces($order->getSubmission()) ?? 0) > 0;

        try {
            $refund = $this->handleSynchronously(new Envelope(new RefundOrderMessage($uuid, $key, $selection, $releasePlaces), [new EnableFlushStamp()]));
        } catch (RefundNotPossible $exception) {
            return $this->answers->refused($exception->getMessage(), $request->getLocale());
        }

        return $this->done($refund, $request->getLocale());
    }

    private function done(mixed $refund, string $locale): JsonResponse
    {
        if (! $refund instanceof Refund) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the refund.', RefundOrderMessage::class));
        }

        return new JsonResponse([
            'status' => $refund->getStatus()->value,
            'message' => $this->answers->trans($refund->getStatus() === RefundStatus::Refunded ? 'yiggle_hive.commerce.refund.dialog.done' : 'yiggle_hive.commerce.refund.dialog.on_its_way', [
                '%amount%' => $this->answers->amount($refund->getAmountMinor(), $refund->getAmount()->currency, $locale),
            ], $locale),
        ]);
    }
}
