<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Repository;

use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\PickRoundNotFound;

/**
 * @internal
 */
interface PickRoundRepositoryInterface
{
    /**
     * At once, so an order somebody else just started on is refused.
     *
     * @throws PickingRefused
     */
    public function add(PickRound $round): void;

    /**
     * @throws PickRoundNotFound
     */
    public function get(string $id): PickRound;

    /**
     * Under a lock, so of two pickers at one box only one packs it, and the round ends with the last box whoever closes it.
     *
     * @param \Closure(PickRound): void $change
     *
     * @throws PickRoundNotFound
     * @throws PickingRefused
     */
    public function change(string $id, \Closure $change): PickRound;

    /**
     * @return list<PickRound> the oldest first
     */
    public function open(): array;

    /**
     * Orders of which something was not on the shelf the last time.
     *
     * @param list<string> $orderIds
     *
     * @return list<string>
     */
    public function cameUpShort(array $orderIds): array;

    /**
     * @return array<string, int> how many units of which product were not there the last time, by its name
     */
    public function missedOf(string $orderId): array;

    /**
     * @return int how many were removed
     */
    public function removeFinishedBefore(\DateTimeImmutable $moment): int;
}
