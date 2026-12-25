<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\WithdrawMailConsentMessage;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * For somebody who asks by phone or mail. An editor cannot give consent for somebody else.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class WithdrawMailConsentAdminController
{
    public function __construct(
        #[Autowire(service: 'sulu_message_bus')]
        private MessageBusInterface $messageBus,
    ) {
    }

    #[Route('/admin/api/hive/contacts/{id}/mail-consent', name: 'hive_contact_mail_consent_withdraw', methods: ['DELETE'])]
    public function __invoke(string $id): JsonResponse
    {
        $this->messageBus->dispatch(new WithdrawMailConsentMessage($id));

        return new JsonResponse(status: Response::HTTP_NO_CONTENT);
    }
}
