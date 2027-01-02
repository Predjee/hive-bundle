<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\AddMachine;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveMachine;
use Yiggle\Hive\Ticket\Application\Admin\Message\UseMachines;
use Yiggle\Hive\Ticket\Application\Admin\NewMachine;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;

/**
 * The gates of the site that open by themselves, and at which doors they do.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class MachineAdminController
{
    public function __construct(
        private AdminCommands $commands,
    ) {
    }

    /**
     * `{name}`; the answer has the key, for this once.
     */
    #[Route('/admin/api/hive/ticket-doors/{gate}/machines', name: 'hive_ticket_machine_add', methods: ['POST'])]
    public function add(string $gate, Request $request): JsonResponse
    {
        return new JsonResponse([
            'key' => $this->commands->write(new AddMachine($gate, $request->getPayload()->getString('name')), NewMachine::class)->key,
        ], Response::HTTP_CREATED);
    }

    /**
     * `{machines}`, the ids of all that open at this door.
     */
    #[Route('/admin/api/hive/ticket-doors/{gate}/machines', name: 'hive_ticket_machines_use', methods: ['PUT'])]
    public function use(string $gate, Request $request): JsonResponse
    {
        $this->commands->send(new UseMachines($gate, array_values(array_filter($request->getPayload()->all('machines'), is_string(...)))));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/admin/api/hive/ticket-machines/{machine}', name: 'hive_ticket_machine_remove', methods: ['DELETE'])]
    public function remove(string $machine): JsonResponse
    {
        $this->commands->send(new RemoveMachine($machine));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
