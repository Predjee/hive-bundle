<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;

/**
 * Everything a door has to know, so it can go on when the connection does not.
 *
 * @internal
 */
final readonly class DoorList
{
    /**
     * More at once takes more memory than a server gives one request.
     */
    public const int PAGE = 2000;

    /**
     * What changed just before somebody asked may be stored just after it, such as thousands of tickets that are called off at once.
     */
    private const string OVERLAP = '-30 seconds';

    /**
     * @param iterable<DoorNotesInterface> $notes
     */
    public function __construct(
        private DoorRowsInterface $rows,
        private EventDay $day,
        private SiteClock $clock,
        #[AutowireIterator(DoorNotesInterface::class)]
        private iterable $notes = [],
    ) {
    }

    /**
     * What is checked, which tickets there are and the first page of who can come today. Others are asked for when they show up.
     *
     * @param string                  $after `next` of the page before
     * @param \DateTimeImmutable|null $since only the tickets that changed after it
     * @param Part|null               $only  for a door that checks one thing
     *
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion, string $locale, string $after = '', ?\DateTimeImmutable $since = null, ?Part $only = null): array
    {
        $now = $this->clock->now();
        $ends = $this->day->nextAfter($now);
        $ids = $this->rows->page(new DoorPage($occasion->getId(), $ends->modify('-1 day'), $ends, $after, $since), self::PAGE);

        return [
            'id' => $occasion->getId(),
            'title' => $occasion->getTitle(),
            'parts' => array_map(self::part(...), $only === null ? $occasion->getParts() : [$only]),
            'kinds' => array_map(self::kind(...), $occasion->getKinds()),
            'day' => $this->day->of($now),
            'nextDay' => $ends->format(\DATE_ATOM),
            'clock' => $now->format(\DATE_ATOM),
            'now' => $now->modify(self::OVERLAP)->format(\DATE_ATOM),
            'tickets' => $this->rows($ids, $locale),
            'next' => \count($ids) === self::PAGE ? array_last($ids) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function part(Part $part): array
    {
        return [
            'id' => $part->getId(),
            'name' => $part->getName(),
            'from' => $part->getFrom()?->format(\DATE_ATOM),
            'until' => $part->getUntil()?->format(\DATE_ATOM),
            'atChosenTime' => $part->isAtChosenTime(),
            'ownTimes' => $part->hasOwnTimes(),
            'minutesEarly' => $part->getMinutesEarly(),
            'goal' => $part->getGoal(),
            'leaving' => $part->getLeaving()->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function kind(Kind $kind): array
    {
        return [
            'id' => $kind->getId(),
            'name' => $kind->getName(),
            'daysValid' => $kind->getDaysValid(),
            'access' => array_map(static fn (Access $access): array => [
                'part' => $access->getPart()->getId(),
                'times' => $access->getTimes(),
                'per' => $access->getPer()->value,
            ], $kind->getAccess()),
        ];
    }

    /**
     * @param list<string> $ids of tickets
     *
     * @return list<array<string, mixed>>
     */
    public function rows(array $ids, string $locale): array
    {
        $tickets = $this->rows->of($ids, $this->day->of($this->clock->now()));
        $notes = $this->notes(array_values(array_unique(array_filter(array_column($tickets, 'submission')))), $locale);

        return array_map(static fn (array $ticket): array => [
            'id' => $ticket['id'],
            'code' => $ticket['code'],
            'name' => $ticket['name'],
            'label' => $ticket['label'],
            'state' => $ticket['state'],
            'reference' => $ticket['reference'],
            'madeAt' => $ticket['madeAt']->format(\DATE_ATOM),
            'kinds' => $ticket['kinds'],
            'slot' => $ticket['from'] === null || $ticket['until'] === null ? null : self::hours($ticket['from'], $ticket['until']),
            'partSlots' => array_map(static fn (array $slot): array => [
                'part' => $slot['part'],
                ...self::hours($slot['from'], $slot['until']),
            ], $ticket['partSlots']),
            'notes' => $notes[$ticket['submission'] ?? ''] ?? [],
            'entries' => array_map(static fn (array $entry): array => [
                ...$entry,
                'at' => $entry['at']->format(\DATE_ATOM),
                'left' => $entry['left']?->format(\DATE_ATOM),
            ], $ticket['entries']),
        ], $tickets);
    }

    /**
     * @return array{from: string, until: string}
     */
    private static function hours(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        return [
            'from' => $from->format(\DATE_ATOM),
            'until' => $until->format(\DATE_ATOM),
        ];
    }

    /**
     * @param list<string> $submissions
     *
     * @return array<string, list<string>>
     */
    private function notes(array $submissions, string $locale): array
    {
        $notes = [];
        foreach ($submissions === [] ? [] : $this->notes as $source) {
            foreach ($source->notes($submissions, $locale) as $submission => $note) {
                $notes[$submission][] = $note;
            }
        }

        return $notes;
    }
}
