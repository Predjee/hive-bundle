<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal
 */
#[AsController]
final readonly class RetryFailedMessageAdminController
{
    public function __construct(
        private MessageQueueInterface $queue,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(ProcessingCollection::PATH . '/failed-messages/{id}/retry', name: 'hive_processing_failed_message_retry', methods: ['POST'])]
    #[RequiresPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        if (! $this->queue->retry($id)) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.processing.retry.queued', [], 'admin', $request->getLocale()),
        ]);
    }
}
