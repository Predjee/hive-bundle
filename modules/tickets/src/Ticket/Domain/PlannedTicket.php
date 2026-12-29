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
     */
    public function __construct(
        public Occasion $occasion,
        public array $kinds,
        public ?string $holder = null,
        public ?string $label = null,
        public ?TimeSlot $slot = null,
        public ?FormRow $row = null,
    ) {
    }

    public function inRow(FormRow $row): self
    {
        return new self($this->occasion, $this->kinds, $this->holder, $this->label, $this->slot, $row);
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
        return array_sum(array_map(fn (Kind $kind): int => $kind->priceAt($this->slot), $this->kinds));
    }
}
