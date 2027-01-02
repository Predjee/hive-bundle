<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ticket\Application\Admin\Message\AddMachine;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveMachine;
use Yiggle\Hive\Ticket\Application\Admin\Message\UseMachines;
use Yiggle\Hive\Ticket\Application\Admin\NewMachine;
use Yiggle\Hive\Ticket\Application\Gate\GateMachines;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\GateMachine;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;

/**
 * @internal
 */
final readonly class MachineHandlers
{
    public function __construct(
        private GateRepositoryInterface $gates,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function add(AddMachine $message): NewMachine
    {
        $gate = $this->gate($message->gateId);
        $name = trim($message->name);
        if ($name === '' || mb_strlen($name) > Gate::MAX_LENGTH) {
            throw OccasionNotChanged::because('machine_name');
        }
        [$machine, $key] = GateMachines::make($name);
        $this->gates->add($machine);
        $gate->openWith([...$gate->getMachines(), $machine]);

        return new NewMachine($key);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function use(UseMachines $message): void
    {
        $this->gate($message->gateId)->openWith(array_values(array_filter(
            $this->gates->machines(),
            static fn (GateMachine $machine): bool => \in_array($machine->getId(), $message->machineIds, true),
        )));
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveMachine $message): void
    {
        $this->gates->remove(array_find($this->gates->machines(), static fn (GateMachine $machine): bool => $machine->getId() === $message->machineId) ?? throw new TicketNotFound());
    }

    /**
     * Nobody is at a gate to choose what it checks.
     */
    private function gate(string $id): Gate
    {
        $gate = $this->gates->find($id) ?? throw new TicketNotFound();

        return $gate->onlyPart() === null ? throw OccasionNotChanged::because('machine_part') : $gate;
    }
}
