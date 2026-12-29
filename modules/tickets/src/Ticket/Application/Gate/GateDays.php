<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Gate;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * How long a door works. Its last day goes on after midnight, like the event.
 *
 * @internal
 */
final readonly class GateDays
{
    /**
     * For an event that says no end.
     */
    private const string A_WHILE = '+30 days';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string $day such as `2027-05-21`
     */
    public function endOf(string $day): ?\DateTimeImmutable
    {
        $noon = \DateTimeImmutable::createFromFormat('!Y-m-d H', $day . ' 12', $this->clock->now()->getTimezone());

        return $noon === false || $noon->format('Y-m-d') !== $day ? null : $this->day->nextAfter($noon);
    }

    /**
     * The last day of an event, for a new door.
     */
    public function lastOf(Occasion $occasion): string
    {
        $now = $this->clock->now();
        $ends = [
            ...array_map(static fn (Part $part): ?\DateTimeImmutable => $part->getUntil(), $occasion->getParts()),
            ...array_map(static fn (TimeSlot $slot): \DateTimeImmutable => $slot->getEndsAt(), $occasion->usesTimes() ? $this->occasions->slots($occasion, $now) : []),
        ];
        $coming = array_filter($ends, static fn (?\DateTimeImmutable $end): bool => $end !== null && $end > $now);

        return $this->day->of($coming === [] ? $now->modify(self::A_WHILE) : max($coming));
    }
}
