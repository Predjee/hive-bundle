<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\MergeContactMessage;
use Yiggle\Hive\Crm\Application\Merging\MergeNotPossible;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * POST `{into}` says two contacts are one person; DELETE takes that back.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
final class MergeContactAdminController
{
    use HandlesSynchronously;

    private const string PATH = '/admin/api/hive/contacts/{id}/merge';

    public function __construct(
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(self::PATH, name: 'hive_contact_merge', methods: ['POST'])]
    public function merge(string $id, Request $request): JsonResponse
    {
        try {
            $this->send(new MergeContactMessage($id, $request->getPayload()->getString('into')));
        } catch (MergeNotPossible $exception) {
            return new JsonResponse([
                'message' => $this->translator->trans($exception->getMessage(), [], 'admin', $request->getLocale()),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse(status: Response::HTTP_NO_CONTENT);
    }

    #[Route(self::PATH, name: 'hive_contact_merge_undo', methods: ['DELETE'])]
    public function undo(string $id): JsonResponse
    {
        $this->send(new MergeContactMessage($id, null));

        return new JsonResponse(status: Response::HTTP_NO_CONTENT);
    }

    private function send(MergeContactMessage $message): void
    {
        $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
    }
}
