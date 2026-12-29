<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Door;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\MoveTicket;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorRoute;
use Yiggle\Hive\Ticket\UserInterface\Door\PhoneAtDoor;

/**
 * Somebody at the door comes at another time.
 *
 * @internal
 */
#[AsController]
final readonly class DoorTimeController
{
    public function __construct(
        private PhoneAtDoor $phone,
        private OtherTime $other,
        private DoorList $list,
        private AdminCommands $commands,
        private SiteClock $clock,
    ) {
    }

    /**
     * The times of `?day=` with room for them. With `?part=` those of a part with times of its own, on the day they come.
     */
    #[Route(DoorRoute::PATH . '/{ticket}/time', name: 'hive_door_times', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['GET'])]
    public function choices(string $ticket, Request $request): JsonResponse
    {
        $found = $this->phone->ticket($this->phone->of($request), $ticket);

        $part = $found->getOccasion()->part($request->query->getString('part'));
        $now = $part === null ? $found->getSlot() : $found->slotAt($part);

        return new JsonResponse([
            'people' => \count($this->other->together($found, $part)),
            'times' => array_map(fn (TimeSlot $slot): array => [
                'id' => $slot->getId(),
                'from' => $this->clock->write($slot->getStartsAt()),
                'until' => $this->clock->write($slot->getEndsAt()),
                'dearer' => $slot->getSurchargeMinor() - ($now?->getSurchargeMinor() ?? 0),
            ], $this->other->choices($found, 1, false, $request->query->getString('day') ?: null, $part)),
        ]);
    }

    /**
     * `{time, together}`
     */
    #[Route(DoorRoute::PATH . '/{ticket}/time', name: 'hive_door_move', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['PUT'])]
    public function choose(string $ticket, Request $request): JsonResponse
    {
        $found = $this->phone->ticket($this->phone->of($request), $ticket);
        /** @var list<Ticket> $moved */
        $moved = $this->commands->send(new MoveTicket($found->getId(), $request->getPayload()->getString('time'), $request->getPayload()->getBoolean('together')));

        return new JsonResponse([
            'tickets' => $this->list->rows(array_map(static fn (Ticket $ticket): string => $ticket->getId(), $moved), $request->getLocale()),
        ]);
    }
}
