<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Places;

use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Occupancy;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * What fits in at a time when an event, or a part with times of its own, says how many can be inside at once: times that run through each other count
 * together.
 *
 * @internal
 */
final readonly class CrowdLimit
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
    ) {
    }

    /**
     * @param list<TimeSlot>     $slots
     * @param array<string, int> $taken people by time, of the whole event
     *
     * @return array<string, int> by time, only where there is a limit
     */
    public function left(array $slots, array $taken): array
    {
        $left = [];
        foreach (self::byRoom($slots) as $together) {
            $occupancy = new Occupancy($this->near($together), $taken);
            foreach ($together as $slot) {
                $left[$slot->getId()] = max(0, (int) $slot->getRoom()->getMostInside() - $occupancy->peakDuring($slot));
            }
        }

        return $left;
    }

    /**
     * Those with whom somebody of these times can be inside.
     *
     * @param non-empty-list<TimeSlot> $slots of one room
     *
     * @return list<TimeSlot>
     */
    public function near(array $slots): array
    {
        $first = min(array_map(static fn (TimeSlot $slot): \DateTimeImmutable => $slot->getStartsAt(), $slots));
        $last = max(array_map(static fn (TimeSlot $slot): \DateTimeImmutable => $slot->leavesAt(), $slots));

        return $this->occasions->slotsFor($slots[0]->getOccasion(), $slots[0]->getPart(), $first->modify(\sprintf('-%d minutes', $slots[0]->getRoom()->getStayMinutes() ?? 0)), $last);
    }

    /**
     * @param list<TimeSlot> $slots
     *
     * @return array<string, non-empty-list<TimeSlot>>
     */
    private static function byRoom(array $slots): array
    {
        $rooms = [];
        foreach ($slots as $slot) {
            if ($slot->getRoom()->getMostInside() !== null) {
                $rooms[$slot->getRoom()->getId()][] = $slot;
            }
        }

        return $rooms;
    }
}
