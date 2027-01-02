<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\GateInput;
use Yiggle\Hive\Ticket\Application\Admin\GateView;
use Yiggle\Hive\Ticket\Application\Admin\MachinesView;
use Yiggle\Hive\Ticket\Application\Admin\Message\DisconnectPhone;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveGate;
use Yiggle\Hive\Ticket\Application\Admin\Message\RenewGateLink;
use Yiggle\Hive\Ticket\Application\Admin\Message\SaveGate;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The doors of an event, and the phones that scan there. Nobody lets a phone do what they may not do themselves.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class GateAdminController
{
    private const string PATH = '/admin/api/hive/tickets/{id}/doors';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private GateRepositoryInterface $gates,
        private GateView $view,
        private MachinesView $machines,
        private AdminCommands $commands,
        private SecurityCheckerInterface $security,
    ) {
    }

    #[Route(self::PATH, name: 'hive_ticket_gates', methods: ['GET'])]
    public function show(string $id, Request $request): JsonResponse
    {
        return $this->answer($id, $request);
    }

    /**
     * `{name, part, until, sells, blocks, opens}`
     */
    #[Route(self::PATH, name: 'hive_ticket_gate_add', methods: ['POST'])]
    public function add(string $id, Request $request): JsonResponse
    {
        $this->commands->write(new SaveGate($id, null, $this->input($request, null)), Gate::class);

        return $this->answer($id, $request, Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{gate}', name: 'hive_ticket_gate_change', methods: ['PUT'])]
    public function change(string $id, string $gate, Request $request): JsonResponse
    {
        $this->commands->write(new SaveGate($id, $gate, $this->input($request, $this->gates->find($gate))), Gate::class);

        return $this->answer($id, $request);
    }

    #[Route(self::PATH . '/{gate}', name: 'hive_ticket_gate_remove', methods: ['DELETE'])]
    public function remove(string $id, string $gate, Request $request): JsonResponse
    {
        $this->commands->send(new RemoveGate($gate));

        return $this->answer($id, $request);
    }

    #[Route(self::PATH . '/{gate}/link', name: 'hive_ticket_gate_link', methods: ['POST'])]
    public function renewLink(string $id, string $gate, Request $request): JsonResponse
    {
        $this->commands->send(new RenewGateLink($gate));

        return $this->answer($id, $request);
    }

    #[Route(self::PATH . '/{gate}/phones/{phone}', name: 'hive_ticket_gate_phone', methods: ['DELETE'])]
    public function disconnect(string $id, string $gate, string $phone, Request $request): JsonResponse
    {
        $this->commands->send(new DisconnectPhone($gate, $phone));

        return $this->answer($id, $request);
    }

    private function input(Request $request, ?Gate $now): GateInput
    {
        $input = GateInput::of($request->toArray());

        return new GateInput(
            $input->name,
            $input->part,
            $input->until,
            $this->may(PermissionTypes::ADD) ? $input->sells : $now?->sells() === true,
            $this->may(PermissionTypes::DELETE) ? $input->blocks : $now?->blocks() === true,
            $input->opens,
        );
    }

    private function may(string $permission): bool
    {
        return $this->security->hasPermission(TicketAdminKeys::SECURITY_CONTEXT, $permission);
    }

    private function answer(string $id, Request $request, int $status = Response::HTTP_OK): JsonResponse
    {
        $occasion = $this->occasions->find($id) ?? throw new TicketNotFound();

        return new JsonResponse([
            ...$this->view->of($occasion, $request->getSchemeAndHttpHost(), $request->getLocale()),
            ...$this->machines->of($request->getSchemeAndHttpHost()),
            'maySell' => $this->may(PermissionTypes::ADD),
            'mayBlock' => $this->may(PermissionTypes::DELETE),
        ], $status);
    }
}
