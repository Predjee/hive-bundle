<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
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

    public function slot(string $id): ?TimeSlot;

    /**
     * @return list<TimeSlot> that end after a moment, the first one first
     */
    public function slots(Occasion $occasion, \DateTimeImmutable $after, ?\DateTimeImmutable $before = null): array;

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
    public function add(Occasion|TimeSlot $record): void;

    public function remove(Occasion|TimeSlot $record): void;

    /**
     * One after the other for the same kind or time, so nobody gets a place that somebody else just took.
     *
     * @template T
     *
     * @param \Closure(): T $change
     *
     * @return T
     */
    public function exclusively(Kind|TimeSlot $record, \Closure $change): mixed;
}
