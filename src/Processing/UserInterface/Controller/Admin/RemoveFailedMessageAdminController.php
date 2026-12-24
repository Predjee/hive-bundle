<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Processing\Application\Admin\ProcessingActivityLogInterface;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal
 */
#[AsController]
final readonly class RemoveFailedMessageAdminController
{
    public function __construct(
        private MessageQueueInterface $queue,
        private ProcessingActivityLogInterface $activity,
    ) {
    }

    #[Route(ProcessingCollection::PATH . '/failed-messages/{id}', name: 'hive_processing_failed_message', methods: ['DELETE'])]
    #[RequiresPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function __invoke(string $id): Response
    {
        if (! $this->queue->remove($id)) {
            throw new NotFoundHttpException();
        }
        $this->activity->failedMessageRemoved($id);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
