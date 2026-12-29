<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Admin\Message\BlockTicket;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\Admin\Message\MoveTicket;
use Yiggle\Hive\Ticket\Application\Admin\Message\TakeBackEntry;
use Yiggle\Hive\Ticket\Application\Door\Door;
use Yiggle\Hive\Ticket\Application\Door\DoorAnswer;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Application\Times\TimeChangedMail;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * @internal
 */
final readonly class TicketHandlers
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private OccasionRepositoryInterface $occasions,
        private Door $door,
        private OtherTime $other,
        private TimeChangedMail $mail,
        private SiteClock $clock,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function letIn(LetIn $message): DoorAnswer
    {
        return $this->door->show($message);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function takeBack(TakeBackEntry $message): Ticket
    {
        return $this->change($message->ticketId, function (Ticket $ticket) use ($message): void {
            $part = $ticket->getOccasion()->part($message->partId);
            if ($part !== null) {
                $ticket->takeBackLast($part, $this->clock->now());
            }
        });
    }

    /**
     * @return list<Ticket>
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function move(MoveTicket $message): array
    {
        $ticket = $this->tickets->find($message->ticketId) ?? throw new TicketNotFound();
        $slot = $this->occasions->slot($message->slotId) ?? throw OccasionNotChanged::because('no_times');
        $moved = $message->together ? $this->other->together($ticket, $slot->getPart()) : [$ticket];
        $this->other->change($moved, $slot);
        $this->mail->send($ticket, $slot);

        return $moved;
    }

    /**
     * What was cancelled with its registration stays cancelled.
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function block(BlockTicket $message): Ticket
    {
        return $this->change($message->ticketId, function (Ticket $ticket) use ($message): void {
            if ($ticket->getState() !== TicketState::Cancelled) {
                $ticket->moveTo($message->blocked ? TicketState::Blocked : TicketState::Valid, $this->clock->now());
            }
        });
    }

    /**
     * @param \Closure(Ticket): void $change
     */
    private function change(string $ticketId, \Closure $change): Ticket
    {
        $ticket = $this->tickets->find($ticketId) ?? throw new TicketNotFound();
        $this->tickets->change($ticket, $change);

        return $ticket;
    }
}
