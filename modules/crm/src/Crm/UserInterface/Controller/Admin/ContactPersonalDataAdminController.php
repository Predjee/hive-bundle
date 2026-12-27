<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\EraseContactMessage;
use Yiggle\Hive\Crm\Application\Forgetting\Erased;
use Yiggle\Hive\Crm\Application\Forgetting\PersonalDataOfContact;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Somebody asks what you know about them, or to be forgotten. It takes the right on every form they sent.
 *
 * @internal
 */
#[AsController]
final readonly class ContactPersonalDataAdminController
{
    private const string PATH = '/admin/api/hive/contacts/{id}/personal-data';

    public function __construct(
        private PersonalDataOfContact $personalData,
        private GrantedForms $grantedForms,
        private TranslatorInterface $translator,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_contact_personal_data', methods: ['GET'])]
    #[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function download(string $id): JsonResponse
    {
        $this->requireOnEveryForm($id, PermissionTypes::VIEW);
        $response = new JsonResponse($this->personalData->export($id));
        $response->setEncodingOptions($response->getEncodingOptions() | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'personal-data.json'));

        return $response->setPrivate();
    }

    #[Route(self::PATH, name: 'hive_contact_personal_data_erase', methods: ['DELETE'])]
    #[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::DELETE)]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function erase(string $id, Request $request): JsonResponse
    {
        $this->requireOnEveryForm($id, PermissionTypes::DELETE);
        $erased = $this->commands->write(new EraseContactMessage($id), Erased::class);
        $said = ['done', ...($erased->keptSubmissions > 0 ? ['kept'] : []), ...($erased->contactStays ? ['stays'] : [])];

        return new JsonResponse([
            'message' => implode(' ', array_map(fn (string $key): string => $this->translator->trans('yiggle_hive.crm.personal_data.' . $key, [
                '{count}' => $erased->keptSubmissions,
            ], 'admin', $request->getLocale()), $said)),
        ]);
    }

    private function requireOnEveryForm(string $contactId, string $permission): void
    {
        foreach ($this->personalData->submissionsOf($contactId) as $submission) {
            $this->grantedForms->require($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, $permission);
        }
    }
}
