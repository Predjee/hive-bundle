<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Ticket;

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
     * With their entries.
     *
     * @return list<Ticket>
     */
    public function ofForm(string $formUuid, ?\DateTimeImmutable $changedSince = null): array;

    /**
     * @param string $day such as `2027-05-18`
     *
     * @return array<string, array{made: int, in: int}> valid tickets, and those that came in on that day, by form
     */
    public function counts(string $day): array;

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
