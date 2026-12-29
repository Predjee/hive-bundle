<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * Occasions with their parts, kinds and times.
 *
 * @internal
 */
interface OccasionRepositoryInterface
{
    public function find(string $id): ?Occasion;

    /**
     * @return list<Occasion> by title
     */
    public function all(): array;

    public function kind(string $id): ?Kind;

    public function part(string $id): ?Part;

    public function slot(string $id): ?TimeSlot;

    /**
     * @return list<TimeSlot> that end after a moment, the first one first, also those of parts with their own
     */
    public function slots(Occasion $occasion, \DateTimeImmutable $after, ?\DateTimeImmutable $before = null): array;

    /**
     * @param Part|null $part with times of its own, null for those of the event
     *
     * @return list<TimeSlot>
     */
    public function slotsFor(Occasion $occasion, ?Part $part, \DateTimeImmutable $after, ?\DateTimeImmutable $before = null): array;

    /**
     * @return list<TimeRule> the usual week first, then by day
     */
    public function rules(Occasion $occasion, ?Part $part): array;

    /**
     * @param list<string> $ids of kinds and times of any occasion
     *
     * @return list<string> those of this one
     */
    public function ofThese(Occasion $occasion, array $ids): array;

    /**
     * As it is stored at this moment, whatever this request read before; whoever changes it now is waited for.
     */
    public function readAgain(Occasion|TimeSlot $record): void;

    /**
     * Stored with the next flush.
     */
    public function add(Occasion|TimeSlot|TimeRule $record): void;

    public function remove(Occasion|TimeSlot|TimeRule $record): void;

    /**
     * One after the other for the same record, so nobody gets a place that somebody else just took.
     *
     * @template T
     *
     * @param \Closure(): T $change
     *
     * @return T
     */
    public function exclusively(Kind|TimeSlot|Occasion $record, \Closure $change): mixed;
}
