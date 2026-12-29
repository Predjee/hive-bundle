<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\BlockTicket;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\Admin\Message\TakeBackEntry;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\Door\ClaimedVisit;
use Yiggle\Hive\Ticket\Application\Door\DoorAnswer;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * One door: who is expected, and who shows a ticket. Several doors work on one list.
 *
 * @internal
 */
#[AsController]
final readonly class DoorAdminController
{
    private const string PATH = '/admin/api/hive/tickets/{id}';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private DoorList $list,
        private AdminCommands $commands,
        private EditorsInterface $editors,
        private SiteClock $clock,
    ) {
    }

    /**
     * With `?after=`, the `next` of the answer before: the page after it. With `?since=`, the `now` of an answer before: only what changed.
     */
    #[Route(self::PATH, name: 'hive_ticket_door', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function show(string $id, Request $request): JsonResponse
    {
        $occasion = $this->occasions->find($id) ?? throw new TicketNotFound();

        return new JsonResponse($this->list->of($occasion, $request->getLocale(), $request->query->getString('after'), $this->clock->read($request->query->getString('since'))));
    }

    /**
     * `{ticket, part, at, visit, anyway, out}`: a code or the id of a ticket, what it is shown for, when that was if it is not now, an id the phone gave the
     * visit so it counts once, and whether to let them in whatever
     * the ticket says, and whether they go instead of come.
     */
    #[Route(self::PATH . '/entries', name: 'hive_ticket_let_in', methods: ['POST'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function letIn(string $id, Request $request): JsonResponse
    {
        $data = $request->getPayload();
        $answer = $this->commands->write(new LetIn(
            $id,
            $data->getString('part'),
            $data->getString('ticket'),
            new ClaimedVisit($this->clock->read($data->getString('at')), $this->editors->current(), $data->getString('visit') ?: null, $data->getBoolean('anyway'), $data->getBoolean('out')),
        ), DoorAnswer::class);

        return new JsonResponse([
            'admission' => $answer->admission->value,
            'ticket' => $answer->ticket === null ? null : $this->row($answer->ticket, $request),
        ]);
    }

    #[Route(self::PATH . '/{ticket}/entry/{part}', name: 'hive_ticket_take_back', methods: ['DELETE'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function takeBack(string $ticket, string $part, Request $request): JsonResponse
    {
        return new JsonResponse($this->row($this->commands->write(new TakeBackEntry($ticket, $part), Ticket::class), $request));
    }

    #[Route(self::PATH . '/{ticket}/block', name: 'hive_ticket_block', methods: ['PUT', 'DELETE'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function block(string $ticket, Request $request): JsonResponse
    {
        return new JsonResponse($this->row($this->commands->write(new BlockTicket($ticket, $request->isMethod('PUT')), Ticket::class), $request));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Ticket $ticket, Request $request): array
    {
        return $this->list->rows([$ticket->getId()], $request->getLocale())[0];
    }
}
