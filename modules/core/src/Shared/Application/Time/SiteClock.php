<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Time;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Shared\Domain\Refusal\UnreadableMoment;

/**
 * Every date and time between a person and the database goes through here. A *moment* is an instant, stored in the time
 * zone PHP runs in; a *day* is a calendar day without a time, such as an invoice date.
 *
 * @api
 */
final readonly class SiteClock
{
    private const string FIELD = 'Y-m-d\TH:i:s';

    private const string DAY = 'Y-m-d';

    public function __construct(
        private SiteTimeZoneInterface $site = new ServerTimeZone(),
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * This moment, ready to be stored.
     */
    public function now(): \DateTimeImmutable
    {
        return self::stored($this->clock->now());
    }

    public function today(): \DateTimeImmutable
    {
        return $this->dayOf($this->clock->now());
    }

    /**
     * The day it was here at that moment.
     */
    public function dayOf(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->local($moment)->format(self::DAY));
    }

    /**
     * The same moment as the clock here shows it: to format it, never to store it.
     */
    public function local(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTimezone($this->site->timeZone());
    }

    /**
     * Midnight here of a calendar day.
     */
    public function midnight(\DateTimeImmutable $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable($day->format(self::DAY), $this->site->timeZone());
    }

    /**
     * The first moment of a day, ready to be compared with stored ones.
     *
     * @param string $day such as `2026-12-31`
     *
     * @throws \InvalidArgumentException
     */
    public function startOf(string $day): \DateTimeImmutable
    {
        return self::stored($this->parsed($day));
    }

    /**
     * The first moment after a day.
     *
     * @param string $day such as `2026-12-31`
     *
     * @throws \InvalidArgumentException
     */
    public function endOf(string $day): \DateTimeImmutable
    {
        return self::stored($this->parsed($day)->modify('+1 day'));
    }

    /**
     * The last day of something that ends then: until midnight is the day before.
     */
    public function lastDayBefore(\DateTimeImmutable $end): \DateTimeImmutable
    {
        return $this->dayOf($end->modify('-1 second'));
    }

    /**
     * What an editor entered in a date and time field; null for an empty field.
     *
     * @throws \InvalidArgumentException
     */
    public function read(mixed $entered): ?\DateTimeImmutable
    {
        if ($entered === null || (\is_string($entered) && trim($entered) === '')) {
            return null;
        }
        if (! \is_string($entered) || preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $entered, $day) !== 1 || ! checkdate((int) $day[2], (int) $day[3], (int) $day[1])) {
            throw new UnreadableMoment();
        }
        try {
            return self::stored(new \DateTimeImmutable($entered, $this->site->timeZone()));
        } catch (\DateMalformedStringException $exception) {
            throw new UnreadableMoment($exception);
        }
    }

    /**
     * A moment as a date and time field takes it.
     */
    public function write(?\DateTimeImmutable $moment): ?string
    {
        return $moment === null ? null : $this->local($moment)->format(self::FIELD);
    }

    /**
     * The day of a moment, written out: "31 December 2026".
     */
    public function dateText(\DateTimeImmutable $moment, string $locale, int $style = \IntlDateFormatter::LONG): string
    {
        return self::dayText($this->local($moment), $locale, $style);
    }

    /**
     * "31 Dec 2026, 18:00"
     */
    public function dateTimeText(\DateTimeImmutable $moment, string $locale, int $date = \IntlDateFormatter::MEDIUM, int $time = \IntlDateFormatter::SHORT): string
    {
        $text = (string) \IntlDateFormatter::formatObject($this->local($moment), [$date, $time], $locale);

        // Between a time and AM or PM, ICU puts a narrow space that many mail programs show as a box.
        return str_replace("\u{202F}", ' ', $text);
    }

    /**
     * The parts of a moment that matter, in the order of the language: `EEEdMMM` is "Sat 12 Jun", `jmm` is "18:00" or "6:00 PM".
     *
     * @param string $parts as ICU names them
     */
    public function text(\DateTimeImmutable $moment, string $parts, string $locale): string
    {
        $pattern = new \IntlDatePatternGenerator($locale)->getBestPattern($parts);

        return str_replace("\u{202F}", ' ', (string) \IntlDateFormatter::formatObject($this->local($moment), $pattern === false ? $parts : $pattern, $locale));
    }

    /**
     * A calendar day, written out: "31 December 2026".
     */
    public static function dayText(\DateTimeInterface $day, string $locale, int $style = \IntlDateFormatter::LONG): string
    {
        return (string) \IntlDateFormatter::formatObject($day, [$style, \IntlDateFormatter::NONE], $locale);
    }

    private function parsed(string $day): \DateTimeImmutable
    {
        $read = \DateTimeImmutable::createFromFormat('!' . self::DAY, $day, $this->site->timeZone());

        // It rolls 2027-02-30 over to March; only a day that reads back the same is one.
        return $read !== false && $read->format(self::DAY) === $day ? $read : throw new UnreadableMoment();
    }

    private static function stored(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }
}
