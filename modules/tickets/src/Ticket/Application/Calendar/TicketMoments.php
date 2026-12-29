<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Calendar;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * When to come with a ticket: the time somebody chose, else when what it opens is open.
 *
 * @internal
 */
final readonly class TicketMoments
{
    public function __construct(
        private SiteClock $clock,
        private EventDay $day,
    ) {
    }

    /**
     * Null when nobody said when.
     */
    public function of(Ticket $ticket): ?Moment
    {
        $slot = $ticket->getSlot();
        if ($slot !== null) {
            return new Moment($slot->getStartsAt(), $slot->getEndsAt(), $slot->isAllDay());
        }
        $parts = array_map(static fn (Access $access): \Yiggle\Hive\Ticket\Domain\Model\Part => $access->getPart(), array_merge(...array_map(static fn (Kind $kind): array => $kind->getAccess(), $ticket->getKinds())));
        $from = array_filter(array_map(static fn (\Yiggle\Hive\Ticket\Domain\Model\Part $part): ?\DateTimeImmutable => $part->getFrom(), $parts));
        $until = array_filter(array_map(static fn (\Yiggle\Hive\Ticket\Domain\Model\Part $part): ?\DateTimeImmutable => $part->getUntil(), $parts));
        if ($from === [] || $until === []) {
            return null;
        }
        $moment = new Moment(min($from), max($until));

        // A time says something about one evening, not about a week.
        return $this->isOneDay($moment) ? $moment : new Moment($moment->from, $moment->until, true);
    }

    /**
     * Also until two at night.
     */
    public function isOneDay(Moment $moment): bool
    {
        return $this->day->of($moment->from) === $this->day->of($moment->until->modify('-1 second'));
    }

    /**
     * "Friday 21 May 2027", or from and until.
     */
    public function days(Moment $moment, string $locale): string
    {
        return $this->between($moment, 'EEEEdMMMM', 'EEEEdMMMMyyyy', $locale);
    }

    /**
     * "Sat 22 May, 19:30 – 01:00", for one part of an event.
     */
    public function short(Moment $moment, string $locale): string
    {
        $days = $this->between($moment, 'EEEdMMM', 'EEEdMMM', $locale);
        $hours = $this->isOneDay($moment) ? $this->hours($moment, $locale) : null;

        return $hours === null ? $days : $days . ', ' . $hours;
    }

    /**
     * Null for a whole day.
     */
    public function hours(Moment $moment, string $locale): ?string
    {
        return $moment->isAllDay ? null : $this->clock->text($moment->from, 'jmm', $locale) . ' – ' . $this->clock->text($moment->until, 'jmm', $locale);
    }

    /**
     * A night that ends on Sunday at two was Saturday.
     */
    private function between(Moment $moment, string $first, string $last, string $locale): string
    {
        $lastDay = $this->clock->text($this->clock->startOf($this->day->of($moment->until->modify('-1 second'))), $last, $locale);

        return $this->isOneDay($moment) ? $lastDay : $this->clock->text($moment->from, $first, $locale) . ' – ' . $lastDay;
    }
}
