<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Application\Access\AccessAnswer;
use Yiggle\Hive\Shared\Application\Access\AccessPointsInterface;
use Yiggle\Hive\Shared\Application\Access\AccessRequest;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\Door\ClaimedVisit;
use Yiggle\Hive\Ticket\Application\Door\DoorAnswer;
use Yiggle\Hive\Ticket\Application\Gate\GateMachines;
use Yiggle\Hive\Ticket\Domain\Admission;

/**
 * Opens a gate for a ticket, by the same rules as a phone at the door.
 *
 * @internal
 */
final readonly class MachinesAtDoors implements AccessPointsInterface
{
    public function __construct(
        private GateMachines $machines,
        private AdminCommands $commands,
    ) {
    }

    #[\Override]
    public function answer(AccessRequest $request): ?AccessAnswer
    {
        $machine = $this->machines->find($request->key);
        if ($machine === null) {
            return null;
        }
        $door = $this->machines->doorFor($machine, $request->code);
        $part = $door?->onlyPart();
        if ($door === null || $part === null) {
            return new AccessAnswer(false, $door === null ? Admission::Unknown->value : 'not_set_up');
        }
        $admission = $this->commands->write(new LetIn(
            $door->getOccasion()->getId(),
            $part->getId(),
            $request->code,
            // Each make counts its scans in its own way, and two gates may count the same.
            new ClaimedVisit(null, $machine->getName(), $request->id === null ? null : Uuid::v5(Uuid::fromString($machine->getId()), $request->id)->toRfc4122(), out: $request->out),
        ), DoorAnswer::class)->admission;

        return new AccessAnswer(\in_array($admission, [Admission::Welcome, Admission::Goodbye], true), $admission->value);
    }
}
