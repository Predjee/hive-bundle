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
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\CreateContactGroupMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\ModifyContactGroupMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\RemoveContactGroupMessage;
use Yiggle\Hive\Crm\Application\Groups\GroupMembers;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * *Contacts > Groups*, with the rights on people.
 *
 * @internal
 */
#[AsController]
final class ContactGroupAdminController
{
    use HandlesSynchronously;

    private const string PATH = '/admin/api/hive/contact-groups';

    private const string CONTEXT = CrmAdminKeys::CONTACTS_SECURITY_CONTEXT;

    public function __construct(
        private readonly ContactGroupRepositoryInterface $groups,
        private readonly GroupMembers $members,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(self::PATH, name: 'hive_contact_groups_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(): JsonResponse
    {
        $rows = array_map(fn (ContactGroup $group): array => [
            'id' => $group->getId(),
            'label' => $group->getName(),
            'people' => \count($this->members->of($group)),
        ], $this->groups->all());

        return new JsonResponse([
            '_embedded' => [
                CrmAdminKeys::RESOURCE_KEY_GROUPS => $rows,
            ],
            'total' => \count($rows),
            'page' => 1,
            'pages' => 1,
            'limit' => max(1, \count($rows)),
        ]);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_contact_groups_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id): JsonResponse
    {
        return new JsonResponse(self::data($this->groups->get($id)));
    }

    #[Route(self::PATH, name: 'hive_contact_groups_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function create(Request $request): JsonResponse
    {
        return new JsonResponse(self::data($this->send(new CreateContactGroupMessage(self::name($request), $this->conditions($request)))), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_contact_groups_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, Request $request): JsonResponse
    {
        return new JsonResponse(self::data($this->send(new ModifyContactGroupMessage($id, self::name($request), $this->conditions($request)))));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_contact_groups_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        self::data($this->send(new RemoveContactGroupMessage($id)));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function send(object $message): ?ContactGroup
    {
        $group = $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));

        return $group instanceof ContactGroup ? $group : null;
    }

    private static function name(Request $request): string
    {
        $name = trim($request->getPayload()->getString('name'));

        return $name !== '' && mb_strlen($name) <= ContactGroup::MAX_NAME_LENGTH ? $name : throw new BadRequestHttpException('A group needs a name.');
    }

    /**
     * @return array<string, mixed> what was filled in, of the fields a condition knows
     */
    private function conditions(Request $request): array
    {
        $keys = array_merge(...array_map(static fn (object $condition): array => $condition::payloadKeys(), $this->members->conditions()));

        return array_filter(array_intersect_key($request->getPayload()->all(), array_flip($keys)), static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    private static function data(?ContactGroup $group): array
    {
        return $group === null ? throw new NotFoundHttpException() : [
            ...$group->getConditions(),
            'id' => $group->getId(),
            'name' => $group->getName(),
        ];
    }
}
