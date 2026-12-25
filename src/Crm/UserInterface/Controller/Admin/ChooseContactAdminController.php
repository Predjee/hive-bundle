<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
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
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\ChooseContactMessage;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The editor knows better whose submission it is: `{contactId}`.
 *
 * @internal
 */
#[AsController]
final class ChooseContactAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly FormAccessInterface $formAccess,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/submissions/{uuid}/contact', name: CrmAdminKeys::CHOOSE_ROUTE, methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    #[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $submission = $this->submissions->findByUuid($uuid) ?? throw new NotFoundHttpException();
        $this->formAccess->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT) || throw new AccessDeniedHttpException();
        $person = $this->handleSynchronously(new Envelope(new ChooseContactMessage($uuid, $request->getPayload()->getString('contactId'))));
        if (! $person instanceof Person) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.crm.choose.done', [
                '{name}' => $person->name,
            ], 'admin', $request->getLocale()),
        ]);
    }
}
