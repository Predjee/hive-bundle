<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\Input\UpdateSubmissionInput;
use Yiggle\Hive\Submission\Application\Admin\Message\ModifySubmissionMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailView;
use Yiggle\Hive\Submission\Application\Admin\SubmissionNotFound;
use Yiggle\Hive\Submission\Domain\Model\FollowUpIsOff;

/**
 * The editor's handled mark and internal note.
 *
 * @internal
 */
#[AsController]
final class UpdateSubmissionAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly GrantedSubmissions $submissions,
        private readonly SubmissionDetailView $detail,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/submissions/{uuid}', name: 'hive_submissions_update', methods: ['PUT'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, #[MapRequestPayload] UpdateSubmissionInput $input, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        try {
            $this->handleSynchronously(new Envelope(new ModifySubmissionMessage($uuid, $input->handled, $input->internalNote), [new EnableFlushStamp()]));
        } catch (FollowUpIsOff $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        } catch (SubmissionNotFound) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse($this->detail->of($this->submissions->get($uuid, PermissionTypes::VIEW), $request->getLocale()));
    }
}
