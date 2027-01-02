<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shared\Application\Access\GateOpeners;
use Yiggle\Hive\Ticket\Application\Admin\GateInput;
use Yiggle\Hive\Ticket\Application\Admin\Message\DisconnectPhone;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveGate;
use Yiggle\Hive\Ticket\Application\Admin\Message\RenewGateLink;
use Yiggle\Hive\Ticket\Application\Admin\Message\SaveGate;
use Yiggle\Hive\Ticket\Application\Gate\GateDays;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
final readonly class GateHandlers
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private GateRepositoryInterface $gates,
        private GateDays $days,
        private GateOpeners $openers,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function save(SaveGate $message): Gate
    {
        $occasion = $this->occasions->find($message->occasionId) ?? throw new TicketNotFound();
        $gate = $message->id === null ? null : $this->gate($message->id);
        $until = $this->until($message->input);
        if ($gate === null) {
            $gate = new Gate($occasion, $message->input->name, $until);
            $this->gates->add($gate);
        }
        $gate->change($message->input->name, $until, $message->input->part === null ? null : $occasion->part($message->input->part));
        $gate->allow($message->input->sells, $message->input->blocks);
        $gate->openFor($this->opens($message->input->opens, $gate));

        return $gate;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveGate $message): void
    {
        $this->gates->remove($this->gate($message->id));
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function renewLink(RenewGateLink $message): void
    {
        $this->gate($message->id)->renewLink();
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function disconnect(DisconnectPhone $message): void
    {
        $this->gate($message->gateId)->disconnect($message->phoneId);
    }

    /**
     * One that is not connected at the moment stays; another has to be one of those there are.
     */
    private function opens(?string $wanted, Gate $gate): ?string
    {
        return $wanted === null || $wanted === $gate->getOpens() || \array_key_exists($wanted, $this->openers->all()) ? $wanted : throw OccasionNotChanged::because('opens');
    }

    private function until(GateInput $input): \DateTimeImmutable
    {
        if ($input->name === '' || mb_strlen($input->name) > Gate::MAX_LENGTH) {
            throw OccasionNotChanged::because('door_name');
        }

        return $this->days->endOf($input->until) ?? throw OccasionNotChanged::because('door_until');
    }

    private function gate(string $id): Gate
    {
        return $this->gates->find($id) ?? throw new TicketNotFound();
    }
}
