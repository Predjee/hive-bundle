<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Places;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Locks what somebody takes places of, in the same order whoever does it, so nobody waits for somebody who waits for them. Where a limit goes for times
 * together, one lock on their own time says nothing about the others: then the event is locked first.
 *
 * @internal
 */
final readonly class PlacesLock
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
    ) {
    }

    /**
     * @template T
     *
     * @param non-empty-list<Kind|TimeSlot> $records of one event
     * @param \Closure(): T                 $change
     *
     * @return T
     */
    public function during(array $records, \Closure $change): mixed
    {
        usort($records, static fn (Kind|TimeSlot $one, Kind|TimeSlot $other): int => $one->getId() <=> $other->getId());
        $occasion = $records[0]->getOccasion();
        $locked = $occasion->limitsCrowds() ? [$occasion, ...$records] : $records;
        foreach (array_reverse($locked) as $record) {
            $inner = $change;
            $change = fn (): mixed => $this->occasions->exclusively($record, $inner);
        }

        return $change();
    }
}
