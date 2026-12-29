<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Mail;

use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Ticket\Application\Calendar\TicketMoments;
use Yiggle\Hive\Ticket\Application\Offer\TimeTexts;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * What a mail says about tickets: who comes together to the same thing is one card.
 *
 * @internal
 */
final readonly class TicketCards
{
    /**
     * A class of thirty is a number, not a page of names.
     */
    private const int MOST_NAMES = 8;

    public function __construct(
        private TicketMoments $moments,
        private TimeTexts $times,
    ) {
    }

    /**
     * @param list<Ticket> $tickets
     *
     * @return list<array{event: string, days: string|null, hours: string|null, place: string|null, parts: list<string>, people: list<string>}>
     */
    public function of(array $tickets, string $locale): array
    {
        $together = [];
        foreach ($tickets as $ticket) {
            $key = implode('|', [$ticket->getOccasion()->getId(), ...array_map(static fn (TimeSlot $slot): string => $slot->getId(), $ticket->getSlots())]);
            $together[$key][] = $ticket;
        }

        return array_values(array_map(fn (array $of): array => $this->card($of, $locale), $together));
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     *
     * @return array{event: string, days: string|null, hours: string|null, place: string|null, parts: list<string>, people: list<string>}
     */
    private function card(array $tickets, string $locale): array
    {
        $moment = $this->moments->of($tickets[0]);

        return [
            'event' => $tickets[0]->getOccasion()->getTitle(),
            'days' => $moment === null ? null : $this->moments->days($moment, $locale),
            'hours' => $moment === null ? null : $this->moments->hours($moment, $locale),
            'place' => $tickets[0]->getOccasion()->getPlace(),
            'parts' => array_map(fn (TimeSlot $slot): string => $slot->getPart()?->getName() . ': ' . $this->times->time($slot, $locale), $tickets[0]->getPartSlots()),
            'people' => self::people($tickets),
        ];
    }

    /**
     * By name when each has one, else how many of each: who buys five has five in their own name.
     *
     * @param list<Ticket> $tickets
     *
     * @return list<string>
     */
    private static function people(array $tickets): array
    {
        $names = array_filter(array_map(static fn (Ticket $ticket): ?string => $ticket->getHolder(), $tickets));
        if (\count($tickets) <= self::MOST_NAMES && \count(array_unique($names)) === \count($tickets)) {
            return array_map(static fn (Ticket $ticket): string => Joined::with(', ', [$ticket->getHolder(), $ticket->getLabel()]), $tickets);
        }
        $count = array_count_values(array_map(static fn (Ticket $ticket): string => (string) $ticket->getLabel(), $tickets));

        return array_map(static fn (string|int $label, int $times): string => trim($times . ' × ' . $label, ' ×'), array_keys($count), $count);
    }
}
