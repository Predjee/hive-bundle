<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Calendar;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * What somebody puts in their calendar with one tap (RFC 5545), once for each time they come.
 *
 * @internal
 */
final readonly class CalendarFile
{
    private const string MOMENT = 'Ymd\THis\Z';

    public function __construct(
        private TicketMoments $moments,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param list<Ticket> $tickets
     *
     * @return string|null null when none of them says when
     */
    public function of(array $tickets): ?string
    {
        $events = [];
        foreach ($tickets as $ticket) {
            $moment = $this->moments->of($ticket);
            if ($moment !== null) {
                $id = $ticket->getOccasion()->getId() . '-' . $moment->from->getTimestamp();
                $events[$id] ??= $this->event($id, $ticket, $moment);
            }
        }

        return $events === [] ? null : implode('', array_map(self::line(...), ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Yiggle//Hive//EN', 'METHOD:PUBLISH', ...array_merge(...array_values($events)), 'END:VCALENDAR']));
    }

    /**
     * @return list<string>
     */
    private function event(string $id, Ticket $ticket, Moment $moment): array
    {
        $occasion = $ticket->getOccasion();

        return [
            'BEGIN:VEVENT',
            'UID:' . $id . '@yiggle-hive',
            'DTSTAMP:' . self::utc($this->clock->now()),
            ...($moment->isAllDay ? [
                'DTSTART;VALUE=DATE:' . $this->clock->local($moment->from)->format('Ymd'),
                // The first day it is not any more.
                'DTEND;VALUE=DATE:' . $this->clock->local($moment->until->modify('-1 second'))->modify('+1 day')->format('Ymd'),
            ] : [
                'DTSTART:' . self::utc($moment->from),
                'DTEND:' . self::utc($moment->until),
            ]),
            'SUMMARY:' . self::text($occasion->getTitle()),
            ...($occasion->getPlace() === null ? [] : ['LOCATION:' . self::text($occasion->getPlace())]),
            'END:VEVENT',
        ];
    }

    private static function utc(\DateTimeImmutable $moment): string
    {
        return $moment->setTimezone(new \DateTimeZone('UTC'))->format(self::MOMENT);
    }

    private static function text(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }

    /**
     * At most 75 bytes on a line, never through the middle of a letter.
     */
    private static function line(string $line): string
    {
        $lines = [];
        while (\strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $lines[] = $part;
            $line = substr($line, \strlen($part));
        }

        return implode("\r\n ", [...$lines, $line]) . "\r\n";
    }
}
