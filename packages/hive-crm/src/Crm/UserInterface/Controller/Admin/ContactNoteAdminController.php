<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\AddContactNoteMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\ChangeContactNoteMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\RemoveContactNoteMessage;
use Yiggle\Hive\Crm\Application\Notes\ContactNotes;
use Yiggle\Hive\Crm\Domain\Model\ContactNote;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;

/**
 * Notes on a contact, and *Contacts > Follow-up*, with the rights on people.
 *
 * @internal
 */
#[AsController]
final readonly class ContactNoteAdminController
{
    private const string OF_CONTACT = '/admin/api/hive/contacts/{id}/notes';

    private const string ONE = '/admin/api/hive/contact-notes/{id}';

    private const string CONTEXT = CrmAdminKeys::CONTACTS_SECURITY_CONTEXT;

    public function __construct(
        private ContactNotes $notes,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/contact-follow-ups', name: 'hive_contact_follow_ups', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function followUps(): JsonResponse
    {
        return ListAnswer::whole(CrmAdminKeys::RESOURCE_KEY_FOLLOW_UPS, $this->notes->toFollowUp());
    }

    #[Route(self::OF_CONTACT, name: 'hive_contact_notes', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(string $id): JsonResponse
    {
        return new JsonResponse([
            'notes' => $this->notes->of($id),
            'editors' => $this->notes->editors(),
        ]);
    }

    #[Route(self::OF_CONTACT, name: 'hive_contact_notes_add', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function add(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new AddContactNoteMessage($id, self::text($request), self::dueOn($request), $this->assignedTo($request)));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(self::ONE, name: 'hive_contact_notes_change', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function change(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new ChangeContactNoteMessage($id, self::text($request), self::dueOn($request), $request->getPayload()->getBoolean('done'), $this->assignedTo($request)));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(self::ONE, name: 'hive_contact_notes_remove', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function remove(string $id): JsonResponse
    {
        $this->commands->send(new RemoveContactNoteMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Somebody who left no longer comes back to it, so it is for anybody again.
     */
    private function assignedTo(Request $request): ?int
    {
        $id = $request->getPayload()->getInt('assignedTo');

        return \in_array($id, array_column($this->notes->editors(), 'id'), true) ? $id : null;
    }

    private static function text(Request $request): string
    {
        $text = trim($request->getPayload()->getString('text'));

        return $text !== '' && mb_strlen($text) <= ContactNote::MAX_LENGTH ? $text : throw new BadRequestHttpException('A note needs a text.');
    }

    private static function dueOn(Request $request): ?\DateTimeImmutable
    {
        $day = $request->getPayload()->getString('dueOn');
        $read = $day === '' ? null : \DateTimeImmutable::createFromFormat('!Y-m-d', $day);

        return $read === false || ($read !== null && $read->format('Y-m-d') !== $day) ? throw new BadRequestHttpException('A day is written as 2028-01-31.') : $read;
    }
}
