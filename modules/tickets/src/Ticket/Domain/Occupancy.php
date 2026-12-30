<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * How many are inside at each moment, from the times people chose. Somebody who leaves when another comes is not there with them.
 *
 * @internal
 */
final readonly class Occupancy
{
    /**
     * @var list<int> when somebody comes or leaves, in order
     */
    private array $moments;

    /**
     * @var list<int> how many are inside from that moment on
     */
    private array $inside;

    /**
     * @param list<TimeSlot>     $slots
     * @param array<string, int> $taken people by time
     */
    public function __construct(array $slots, array $taken)
    {
        $changes = [];
        foreach ($slots as $slot) {
            $people = $slot->isCalledOff() ? 0 : $taken[$slot->getId()] ?? 0;
            $comes = $slot->getStartsAt()->getTimestamp();
            $leaves = $slot->leavesAt()->getTimestamp();
            $changes[$comes] = ($changes[$comes] ?? 0) + $people;
            $changes[$leaves] = ($changes[$leaves] ?? 0) - $people;
        }
        ksort($changes);
        $inside = 0;
        $counts = [];
        foreach ($changes as $change) {
            $counts[] = $inside += $change;
        }
        $this->moments = array_keys($changes);
        $this->inside = $counts;
    }

    /**
     * The most there are at once while somebody of this time, one of those it was made with, is inside.
     */
    public function peakDuring(TimeSlot $slot): int
    {
        $leaves = $slot->leavesAt()->getTimestamp();
        $peak = 0;
        for ($at = $this->indexOf($slot->getStartsAt()->getTimestamp()); $at < \count($this->moments) && $this->moments[$at] < $leaves; ++$at) {
            $peak = max($peak, $this->inside[$at]);
        }

        return $peak;
    }

    private function indexOf(int $moment): int
    {
        $low = 0;
        $high = \count($this->moments);
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            $this->moments[$middle] < $moment ? $low = $middle + 1 : $high = $middle;
        }

        return $low;
    }
}
