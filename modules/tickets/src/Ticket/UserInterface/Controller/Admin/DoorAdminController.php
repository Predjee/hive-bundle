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
use Yiggle\Hive\Ticket\Application\Door\DoorAnswer;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;

/**
 * One door: who is expected, and who shows a ticket. Several doors work on one list.
 *
 * @internal
 */
#[AsController]
final readonly class DoorAdminController
{
    private const string PATH = '/admin/api/hive/tickets/{form}';

    public function __construct(
        private TicketTermsRepositoryInterface $terms,
        private DoorList $list,
        private AdminCommands $commands,
        private EditorsInterface $editors,
        private SiteClock $clock,
    ) {
    }

    /**
     * With `?since=`, the `now` of the answer before: only what changed.
     */
    #[Route(self::PATH, name: 'hive_ticket_door', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function show(string $form, Request $request): JsonResponse
    {
        $terms = $this->terms->ofForm($form) ?? throw new TicketNotFound();

        return new JsonResponse($this->list->of($terms, $request->getLocale(), $this->clock->read($request->query->getString('since'))));
    }

    /**
     * `{ticket, at}`: a code or the id of a ticket, and when it was shown if that is not now.
     */
    #[Route(self::PATH . '/entries', name: 'hive_ticket_let_in', methods: ['POST'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function letIn(string $form, Request $request): JsonResponse
    {
        $data = $request->getPayload();
        $answer = $this->commands->write(new LetIn($form, $data->getString('ticket'), $this->clock->read($data->getString('at')), $this->editors->current()), DoorAnswer::class);

        return new JsonResponse([
            'admission' => $answer->admission->value,
            'ticket' => $answer->ticket === null ? null : $this->row($answer->ticket, $request),
        ]);
    }

    #[Route(self::PATH . '/{ticket}/entry', name: 'hive_ticket_take_back', methods: ['DELETE'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function takeBack(string $ticket, Request $request): JsonResponse
    {
        return new JsonResponse($this->row($this->commands->write(new TakeBackEntry($ticket), Ticket::class), $request));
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
        return $this->list->rows([$ticket], $request->getLocale())[0];
    }
}
