<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Repository;

use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;

/**
 * @api
 * @use-only
 */
interface ReservationRepositoryInterface
{
    public function find(string $submissionUuid, ItemReference $item): ?Reservation;

    /**
     * @return list<Reservation>
     */
    public function forSubmission(string $submissionUuid, string $itemPrefix = ''): array;

    public function save(Reservation ...$reservations): void;

    /**
     * Per item reference that starts with the prefix.
     *
     * @return array<string, int>
     */
    public function waitingByItem(string $itemPrefix, \DateTimeImmutable $now): array;

    /**
     * Reads it again as stored at this moment and keeps it to this transaction, as another request may have changed it
     * while this one waited.
     */
    public function lock(Reservation $reservation): void;

    /**
     * Units of one item held for other submissions, as stored at this moment: call it while the item's stock is locked.
     */
    public function waitingFor(ItemReference $item, string $exceptSubmissionUuid, \DateTimeImmutable $now): int;

    /**
     * Units of one item that others hold or have, as stored at this moment: for an item whose stock is not counted elsewhere. Call it while something is
     * locked that every reservation of the item locks too.
     */
    public function takenOf(ItemReference $item, string $exceptSubmissionUuid, \DateTimeImmutable $now): int;

    /**
     * As {@see takenOf()}, for more items together and with what everybody holds.
     *
     * @param list<ItemReference> $items
     *
     * @return array<string, int> by reference, only of those that have any
     */
    public function takenOfAll(array $items, \DateTimeImmutable $now): array;

    /**
     * What is held or taken now, per item reference that starts with the prefix.
     *
     * @return array<string, int>
     */
    public function takenByItem(string $itemPrefix, \DateTimeImmutable $now): array;

    /**
     * For the submissions that have any.
     *
     * @param list<string> $submissionUuids
     * @return array<string, int> keyed by submission uuid
     */
    public function overLimitBySubmission(array $submissionUuids): array;
}
