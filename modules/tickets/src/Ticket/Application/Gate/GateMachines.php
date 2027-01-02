<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Gate;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\GateMachine;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketCode;

/**
 * The gates that open by themselves, and the doors of events they open.
 *
 * @internal
 */
final readonly class GateMachines
{
    private const string SEEN_LATELY = '-1 minute';

    public function __construct(
        private GateRepositoryInterface $gates,
        private TicketRepositoryInterface $tickets,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return array{GateMachine, string} the key is told once, as only a hash of it is kept
     */
    public static function make(string $name): array
    {
        $key = bin2hex(random_bytes(32));

        return [new GateMachine($name, self::hash($key)), $key];
    }

    public function find(#[\SensitiveParameter] string $key): ?GateMachine
    {
        $machine = $this->gates->machineWith(self::hash($key));
        $now = $this->clock->now();
        if ($machine !== null && ($machine->getSeenAt() === null || $machine->getSeenAt() < $now->modify(self::SEEN_LATELY))) {
            $machine->isSeen($now);
            $this->gates->flush();
        }

        return $machine;
    }

    /**
     * The door of the event this ticket is for. Two events can share a gate on one evening.
     */
    public function doorFor(GateMachine $machine, string $code): ?Gate
    {
        $occasion = $this->tickets->ofCode(TicketCode::written($code))?->getOccasion();
        $now = $this->clock->now();

        return array_find($this->gates->withMachine($machine), static fn (Gate $gate): bool => $gate->getOccasion() === $occasion && $gate->worksAt($now));
    }

    private static function hash(#[\SensitiveParameter] string $key): string
    {
        return hash('sha256', $key);
    }
}
