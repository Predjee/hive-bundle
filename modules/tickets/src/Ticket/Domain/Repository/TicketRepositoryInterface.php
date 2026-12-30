<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * @internal
 */
interface TicketRepositoryInterface
{
    public function find(string $id): ?Ticket;

    /**
     * @param string $code as it is written
     */
    public function ofCode(string $code): ?Ticket;

    /**
     * @return list<Ticket> by place
     */
    public function ofSubmission(string $submissionUuid): array;

    /**
     * @return list<Ticket> by place
     */
    public function ofSale(string $saleId): array;

    /**
     * All of them, with their entries. Read a part at a time, and forgotten after: change nothing in between.
     *
     * @return iterable<Ticket>
     */
    public function eachOf(string $occasionId): iterable;

    /**
     * @param string $day such as `2027-05-18`
     *
     * @return array<string, array{made: int, in: int}> valid tickets, and those that came in on that day, by occasion
     */
    public function counts(string $day): array;

    /**
     * @return array<string, int> valid tickets that were sold at the door, by the id of their kinds and times
     */
    public function soldAtTheDoor(Occasion $occasion): array;

    /**
     * As stored at this moment, also when this transaction read before it waited for a lock. Call it while something is locked that every sale at these
     * times locks too.
     *
     * @param list<string> $slotIds
     *
     * @return array<string, int> tickets by time
     */
    public function soldAtTheDoorNow(array $slotIds): array;

    /**
     * @return array<string, true> the ids of kinds, parts and times that a ticket or an entry holds on to
     */
    public function inUse(Occasion $occasion): array;

    /**
     * What everybody has for a time changed, so doors ask for them again.
     */
    public function changedAt(TimeSlot $slot, \DateTimeImmutable $now): void;

    /**
     * Stored with the next flush.
     */
    public function add(Ticket $ticket): void;

    public function flush(): void;

    /**
     * One at a time per ticket, so two doors never let the same one in.
     *
     * @template T
     *
     * @param \Closure(Ticket): T $change
     *
     * @return T
     */
    public function change(Ticket $ticket, \Closure $change): mixed;
}
