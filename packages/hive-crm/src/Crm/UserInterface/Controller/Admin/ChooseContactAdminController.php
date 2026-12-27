<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\ChooseContactMessage;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The editor knows better whose submission it is: `{contactId}`.
 *
 * @internal
 */
#[AsController]
final readonly class ChooseContactAdminController
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private TranslatorInterface $translator,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}/contact', name: CrmAdminKeys::CHOOSE_ROUTE, methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    #[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        $person = $this->commands->send(new ChooseContactMessage($uuid, $request->getPayload()->getString('contactId')));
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
