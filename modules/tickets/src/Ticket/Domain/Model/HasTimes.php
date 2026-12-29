<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * When somebody comes with a ticket: at one time for the event, and at another one for each part that has its own.
 *
 * @internal
 */
trait HasTimes
{
    #[ORM\ManyToOne(targetEntity: TimeSlot::class)]
    #[ORM\JoinColumn(name: 'slot_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?TimeSlot $slot = null;

    /**
     * The times of parts that have their own.
     *
     * @var Collection<int, TimeSlot>
     */
    #[ORM\ManyToMany(targetEntity: TimeSlot::class)]
    #[ORM\JoinTable(name: 'hive_ticket_has_slot')]
    #[ORM\JoinColumn(name: 'ticket_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'slot_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $partSlots;

    /**
     * They come at another time than they chose first, so a correction does not put that back.
     */
    #[ORM\Column(name: 'time_changed', type: Types::BOOLEAN)]
    private bool $timeChanged = false;

    public function getSlot(): ?TimeSlot
    {
        return $this->slot;
    }

    /**
     * @return list<TimeSlot>
     */
    public function getPartSlots(): array
    {
        return array_values($this->partSlots->toArray());
    }

    /**
     * When they come to this part: at its own time, or at that of the event.
     */
    public function slotAt(Part $part): ?TimeSlot
    {
        return $part->hasOwnTimes() ? array_find($this->getPartSlots(), static fn (TimeSlot $slot): bool => $slot->getPart() === $part) : $this->slot;
    }

    /**
     * @return list<TimeSlot> all of them, that of the event first
     */
    public function getSlots(): array
    {
        return [...($this->slot === null ? [] : [$this->slot]), ...$this->getPartSlots()];
    }

    public function isTimeChanged(): bool
    {
        return $this->timeChanged;
    }

    private function moveTime(TimeSlot $slot): void
    {
        $part = $slot->getPart();
        if ($part === null) {
            $this->slot = $slot;
        } else {
            $old = $this->slotAt($part);
            $old === null ? null : $this->partSlots->removeElement($old);
            $this->partSlots->add($slot);
        }
        $this->timeChanged = true;
    }

    /**
     * @return bool whether they come at another time of the event than before
     */
    private function followTimes(PlannedTicket $planned): bool
    {
        if ($this->timeChanged) {
            return false;
        }
        $isOther = $this->slot !== $planned->slot();
        $this->slot = $planned->slot();
        if ($this->getPartSlots() !== $planned->partSlots()) {
            $this->partSlots->clear();
            array_map($this->partSlots->add(...), $planned->partSlots());
        }

        return $isOther;
    }
}
