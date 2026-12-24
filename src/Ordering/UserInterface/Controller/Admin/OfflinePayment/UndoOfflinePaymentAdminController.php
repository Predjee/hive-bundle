<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\UndoOfflinePaymentMessage;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePaymentNotPossible;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Undoes the last offline payment.
 */
#[AsController]
final class UndoOfflinePaymentAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly GrantedOrders $orders,
        private readonly AdminAnswers $answers,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(OfflinePaymentOptionsAdminController::PATH . '/undo', name: 'hive_offline_payment_undo', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $this->orders->forSubmissionEditor($uuid);
        $locale = $request->getLocale();

        try {
            $this->handleSynchronously(new Envelope(new UndoOfflinePaymentMessage($uuid), [new EnableFlushStamp()]));
        } catch (OfflinePaymentNotPossible $exception) {
            return $this->answers->refused($exception->getMessage(), $locale);
        }

        return $this->answers->message('yiggle_hive.commerce.offline_payment.undone', [], $locale);
    }
}
