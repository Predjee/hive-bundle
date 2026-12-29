<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Website;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Calendar\Moment;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;

/**
 * The days of an event somebody comes to more than once, such as four evenings of walking, with those they were there.
 *
 * @internal
 */
final readonly class Stamps
{
    private const int MOST_DAYS = 7;

    public function __construct(
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return list<array{day: string, done: bool}> empty for an event of one day, and for one without an end in sight
     */
    public function of(Ticket $ticket, ?Moment $moment, string $locale): array
    {
        if ($moment === null || $ticket->getSlot() !== null) {
            return [];
        }
        $been = TicketEntry::daysOf($ticket->getEntries());
        $last = $this->day->of($moment->until->modify('-1 second'));
        $stamps = [];
        for ($at = $moment->from; ($day = $this->day->of($at)) <= $last; $at = $at->modify('+1 day')) {
            if (\count($stamps) === self::MOST_DAYS) {
                return [];
            }
            $stamps[] = [
                'day' => $this->clock->text($this->clock->startOf($day), 'EEE', $locale),
                'done' => \in_array($day, $been, true),
            ];
        }

        return \count($stamps) > 1 ? $stamps : [];
    }
}
