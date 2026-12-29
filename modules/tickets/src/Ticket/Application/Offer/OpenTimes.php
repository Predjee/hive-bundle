<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The times somebody can still choose: from now, and no further ahead than the occasion says.
 *
 * @internal
 */
final readonly class OpenTimes
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string|null $day  such as `2027-06-12`
     * @param Part|null   $part with times of its own, null for those of the event
     *
     * @return list<TimeSlot>
     */
    public function of(Occasion $occasion, ?string $day = null, ?Part $part = null): array
    {
        if ($occasion->isCalledOff()) {
            return [];
        }
        $now = $this->clock->now();
        $ahead = $occasion->getDaysAhead();
        $slots = $this->occasions->slotsFor($occasion, $part, $now, $ahead === null ? null : $this->clock->endOf($this->clock->today()->modify(\sprintf('+%d days', $ahead))->format('Y-m-d')));

        return array_values(array_filter($slots, fn (TimeSlot $slot): bool => ! $slot->isCalledOff() && ! $slot->isClosed() && ($day === null || $this->clock->local($slot->getStartsAt())->format('Y-m-d') === $day)));
    }
}
