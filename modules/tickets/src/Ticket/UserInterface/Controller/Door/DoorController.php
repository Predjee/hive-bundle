<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Door;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\BlockTicket;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\Admin\Message\TakeBackEntry;
use Yiggle\Hive\Ticket\Application\Door\ClaimedVisit;
use Yiggle\Hive\Ticket\Application\Door\DoorAnswer;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\Gate\OpensGate;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorRoute;
use Yiggle\Hive\Ticket\UserInterface\Door\PhoneAtDoor;

/**
 * One door: who is expected, and who shows a ticket. Several doors work on one list.
 *
 * @internal
 */
#[AsController]
final readonly class DoorController
{
    public function __construct(
        private PhoneAtDoor $phone,
        private DoorList $list,
        private AdminCommands $commands,
        private SiteClock $clock,
        private OpensGate $gate,
    ) {
    }

    /**
     * With `?after=`, the `next` of the answer before: the page after it. With `?since=`, the `now` of an answer before: only what changed.
     */
    #[Route(DoorRoute::PATH . '/list', name: 'hive_door_list', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $gate = $this->phone->of($request)->getGate();

        return new JsonResponse([
            ...$this->list->of($gate->getOccasion(), $request->getLocale(), $request->query->getString('after'), $this->clock->read($request->query->getString('since')), $gate->getPart()),
            'door' => self::door($gate),
        ]);
    }

    /**
     * `{ticket, part, at, visit, anyway, out}`: a code or the id of a ticket, what it is shown for, when that was if it is not now, an id the phone gave the
     * visit so it counts once, and whether to let them in whatever
     * the ticket says, and whether they go instead of come.
     */
    #[Route(DoorRoute::PATH . '/entries', name: 'hive_door_let_in', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['POST'])]
    public function letIn(Request $request): JsonResponse
    {
        $phone = $this->phone->of($request);
        $data = $request->getPayload();
        $at = $this->clock->read($data->getString('at'));
        $answer = $this->commands->write(new LetIn(
            $phone->getGate()->getOccasion()->getId(),
            self::part($phone->getGate(), $data->getString('part')),
            $data->getString('ticket'),
            new ClaimedVisit($at, $phone->getName(), $data->getString('visit') ?: null, $data->getBoolean('anyway'), $data->getBoolean('out')),
        ), DoorAnswer::class);

        return new JsonResponse([
            'admission' => $answer->admission->value,
            'gate' => $this->gate->after($phone->getGate(), $answer->admission, $at),
            'ticket' => $answer->ticket === null ? null : $this->row($answer->ticket, $request),
        ]);
    }

    #[Route(DoorRoute::PATH . '/{ticket}/entry/{part}', name: 'hive_door_take_back', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['DELETE'])]
    public function takeBack(string $ticket, string $part, Request $request): JsonResponse
    {
        $phone = $this->phone->of($request);

        return new JsonResponse($this->row($this->commands->write(new TakeBackEntry($this->phone->ticket($phone, $ticket)->getId(), self::part($phone->getGate(), $part)), Ticket::class), $request));
    }

    #[Route(DoorRoute::PATH . '/{ticket}/block', name: 'hive_door_block', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['PUT', 'DELETE'])]
    public function block(string $ticket, Request $request): JsonResponse
    {
        $found = $this->phone->ticket($this->phone->thatBlocks($request), $ticket);

        return new JsonResponse($this->row($this->commands->write(new BlockTicket($found->getId(), $request->isMethod('PUT')), Ticket::class), $request));
    }

    /**
     * @return array<string, mixed>
     */
    private static function door(Gate $gate): array
    {
        return [
            'name' => $gate->getName(),
            'until' => $gate->getUntil()->format(\DATE_ATOM),
            'sells' => $gate->sells(),
            'blocks' => $gate->blocks(),
        ];
    }

    private static function part(Gate $gate, string $id): string
    {
        $part = $gate->getOccasion()->part($id);

        return $part !== null && $gate->checks($part) ? $id : throw new TicketNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Ticket $ticket, Request $request): array
    {
        return $this->list->rows([$ticket->getId()], $request->getLocale())[0];
    }
}
