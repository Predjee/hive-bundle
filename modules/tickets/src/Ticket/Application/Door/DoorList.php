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
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * Everything a door has to know, so it can go on when the connection does not.
 *
 * @internal
 */
final readonly class DoorList
{
    /**
     * @param iterable<DoorNotesInterface> $notes
     */
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private EventDay $day,
        private SiteClock $clock,
        #[AutowireIterator(DoorNotesInterface::class)]
        private iterable $notes = [],
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $since only the tickets that changed after it
     *
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion, string $locale, ?\DateTimeImmutable $since = null): array
    {
        $now = $this->clock->now();

        return [
            'id' => $occasion->getId(),
            'title' => $occasion->getTitle(),
            'parts' => array_map(self::part(...), $occasion->getParts()),
            'kinds' => array_map(self::kind(...), $occasion->getKinds()),
            'day' => $this->day->of($now),
            'nextDay' => $this->day->nextAfter($now)->format(\DATE_ATOM),
            'now' => $now->format(\DATE_ATOM),
            'tickets' => $this->rows($this->tickets->ofOccasion($occasion->getId(), $since), $locale),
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
            'minutesEarly' => $part->getMinutesEarly(),
            'goal' => $part->getGoal(),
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
     * @param list<Ticket> $tickets
     *
     * @return list<array<string, mixed>>
     */
    public function rows(array $tickets, string $locale): array
    {
        $submissions = array_values(array_unique(array_filter(array_map(static fn (Ticket $ticket): ?string => $ticket->getSubmission()?->getUuid(), $tickets))));
        $notes = [];
        foreach ($submissions === [] ? [] : $this->notes as $source) {
            foreach ($source->notes($submissions, $locale) as $submission => $note) {
                $notes[$submission][] = $note;
            }
        }

        return array_map(static fn (Ticket $ticket): array => [
            'id' => $ticket->getId(),
            'code' => $ticket->getCode(),
            'name' => $ticket->getHolder(),
            'label' => $ticket->getLabel(),
            'state' => $ticket->getState()->value,
            'reference' => $ticket->getSubmission()?->getReference(),
            'madeAt' => $ticket->getMadeAt()->format(\DATE_ATOM),
            'kinds' => array_map(static fn (Kind $kind): string => $kind->getId(), $ticket->getKinds()),
            'slot' => self::slot($ticket->getSlot()),
            'notes' => $notes[$ticket->getSubmission()?->getUuid() ?? ''] ?? [],
            'entries' => array_map(static fn (TicketEntry $entry): array => [
                'id' => $entry->getId(),
                'part' => $entry->getPart()->getId(),
                'turn' => $entry->getTurn(),
                'day' => $entry->getDay(),
                'at' => $entry->getAt()->format(\DATE_ATOM),
            ], $ticket->getEntries()),
        ], $tickets);
    }

    /**
     * @return array{from: string, until: string}|null
     */
    private static function slot(?TimeSlot $slot): ?array
    {
        return $slot === null ? null : [
            'from' => $slot->getStartsAt()->format(\DATE_ATOM),
            'until' => $slot->getEndsAt()->format(\DATE_ATOM),
        ];
    }
}
