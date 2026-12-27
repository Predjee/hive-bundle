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
     * @return int how many were removed
     */
    public function removeFinishedBefore(\DateTimeImmutable $moment): int;
}
