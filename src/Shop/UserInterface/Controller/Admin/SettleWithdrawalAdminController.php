<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shop\Application\Admin\Order\SettleWithdrawalMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The editor dealt with every withdrawal from an order, by a refund or an answer.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class SettleWithdrawalAdminController
{
    public const string ROUTE = 'hive_shop_withdrawal_settle';

    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private FormAccessInterface $formAccess,
        private TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        private MessageBusInterface $messageBus,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/settle-withdrawal', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $submission = $this->submissions->findByUuid($uuid) ?? throw new NotFoundHttpException();
        $this->formAccess->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT) || throw new AccessDeniedHttpException();
        $this->messageBus->dispatch(new Envelope(new SettleWithdrawalMessage($uuid), [new EnableFlushStamp()]));

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.shop.withdrawal.settled', [], 'admin', $request->getLocale()),
        ]);
    }
}
