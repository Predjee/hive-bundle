<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ticket\Application\Admin\Message\ChangeTime;
use Yiggle\Hive\Ticket\Application\Admin\Message\MakeTimes;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveOccasion;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveTimes;
use Yiggle\Hive\Ticket\Application\Admin\Message\SaveOccasion;
use Yiggle\Hive\Ticket\Application\Admin\OccasionEditor;
use Yiggle\Hive\Ticket\Application\Admin\TicketProductsInterface;
use Yiggle\Hive\Ticket\Application\Admin\TimeMaker;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * @internal
 */
final readonly class OccasionHandlers
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TicketRepositoryInterface $tickets,
        private OccasionEditor $editor,
        private TimeMaker $times,
        private ?TicketProductsInterface $products = null,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function save(SaveOccasion $message): Occasion
    {
        $occasion = $message->id === null ? new Occasion($message->input->title) : $this->occasion($message->id);
        $kinds = $this->editor->change($occasion, $message->input);
        if ($message->id === null) {
            $this->occasions->add($occasion);
        }
        foreach ($message->input->kinds as $kind) {
            $this->products?->sellAs($kinds[$kind->id], $kind->skus);
        }

        return $occasion;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveOccasion $message): void
    {
        $occasion = $this->occasion($message->id);
        if ($this->tickets->inUse($occasion) !== []) {
            throw OccasionNotChanged::because('has_tickets', $occasion->getTitle());
        }
        $this->occasions->remove($occasion);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function makeTimes(MakeTimes $message): int
    {
        return $this->times->make($this->occasion($message->occasionId), $message->input);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function changeTime(ChangeTime $message): TimeSlot
    {
        $slot = $this->occasions->slot($message->slotId) ?? throw new TicketNotFound();
        $this->times->change($slot, $message->input);

        return $slot;
    }

    /**
     * @return int how many are gone
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function removeTimes(RemoveTimes $message): int
    {
        $occasion = $this->occasion($message->occasionId);
        $inUse = $this->tickets->inUse($occasion);
        $gone = 0;
        foreach ($message->slotIds as $id) {
            $slot = isset($inUse[$id]) ? null : $this->occasions->slot($id);
            if ($slot?->getOccasion() === $occasion) {
                $this->occasions->remove($slot);
                ++$gone;
            }
        }

        return $gone;
    }

    private function occasion(string $id): Occasion
    {
        return $this->occasions->find($id) ?? throw new TicketNotFound();
    }
}
