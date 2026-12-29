<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * A ticket somebody is to get.
 *
 * @internal
 */
final readonly class PlannedTicket
{
    /**
     * @param list<Kind>  $kinds
     * @param string|null $label what it is, in words
     * @param list<TimeSlot> $slots when they come: that of the event, and those of parts with their own
     */
    public function __construct(
        public Occasion $occasion,
        public array $kinds,
        public ?string $holder = null,
        public ?string $label = null,
        public array $slots = [],
        public ?FormRow $row = null,
    ) {
    }

    public function inRow(FormRow $row): self
    {
        return new self($this->occasion, $this->kinds, $this->holder, $this->label, $this->slots, $row);
    }

    public function slot(): ?TimeSlot
    {
        return array_find($this->slots, static fn (TimeSlot $slot): bool => $slot->getPart() === null);
    }

    /**
     * @return list<TimeSlot>
     */
    public function partSlots(): array
    {
        return array_values(array_filter($this->slots, static fn (TimeSlot $slot): bool => $slot->getPart() !== null));
    }

    /**
     * @param int $place which of the registration, from 1
     */
    public function ofRegistration(SubmissionInterface $submission, int $place, \DateTimeImmutable $now): Ticket
    {
        return new Ticket($submission, null, $place, $this, $now);
    }

    public function soldAtTheDoor(DoorSale $sale, int $place): Ticket
    {
        return new Ticket(null, $sale, $place, $this, $sale->getSoldAt());
    }

    public function worthMinor(): int
    {
        $slot = $this->slot();

        return array_sum(array_map(static fn (Kind $kind): int => $kind->priceAt($slot), $this->kinds));
    }
}
