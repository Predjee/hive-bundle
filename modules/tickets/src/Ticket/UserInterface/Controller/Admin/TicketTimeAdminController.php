<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\MoveTicket;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * Somebody at the door, or on the phone, comes at another time.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class TicketTimeAdminController
{
    private const string PATH = '/admin/api/hive/tickets/{id}/{ticket}/time';

    public function __construct(
        private TicketRepositoryInterface $tickets,
        private OtherTime $other,
        private DoorList $list,
        private AdminCommands $commands,
        private SiteClock $clock,
    ) {
    }

    /**
     * The times of `?day=` with room for them.
     */
    #[Route(self::PATH, name: 'hive_ticket_time_choices', methods: ['GET'])]
    public function choices(string $ticket, Request $request): JsonResponse
    {
        $found = $this->tickets->find($ticket) ?? throw new TicketNotFound();

        return new JsonResponse([
            'people' => \count($this->other->together($found)),
            'times' => array_map(fn (TimeSlot $slot): array => [
                'id' => $slot->getId(),
                'from' => $this->clock->write($slot->getStartsAt()),
                'until' => $this->clock->write($slot->getEndsAt()),
                'dearer' => $slot->getSurchargeMinor() - ($found->getSlot()?->getSurchargeMinor() ?? 0),
            ], $this->other->choices($found, 1, false, $request->query->getString('day'))),
        ]);
    }

    /**
     * `{time, together}`
     */
    #[Route(self::PATH, name: 'hive_ticket_time_choose', methods: ['PUT'])]
    public function choose(string $ticket, Request $request): JsonResponse
    {
        /** @var list<Ticket> $moved */
        $moved = $this->commands->send(new MoveTicket($ticket, $request->getPayload()->getString('time'), $request->getPayload()->getBoolean('together')));

        return new JsonResponse([
            'tickets' => $this->list->rows(array_map(static fn (Ticket $ticket): string => $ticket->getId(), $moved), $request->getLocale()),
        ]);
    }
}
