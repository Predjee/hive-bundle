<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Website;

use Yiggle\Hive\Ticket\Application\Offer\TimeTexts;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;

/**
 * A ticket as its page shows it.
 *
 * @internal
 */
final readonly class ShownTicket
{
    public function __construct(
        private TicketPicture $picture,
        private TimeTexts $times,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Ticket $ticket, string $locale): array
    {
        return [
            'event' => $ticket->getOccasion()->getTitle(),
            'name' => $ticket->getHolder(),
            'kind' => $ticket->getLabel(),
            'code' => $ticket->getCode(),
            'state' => $ticket->getState()->value,
            'time' => $ticket->getSlot() === null ? null : $this->times->full($ticket->getSlot(), $locale),
            'opens' => self::opens($ticket),
            'days' => TicketEntry::days($ticket->getEntries()),
            'picture' => $this->picture->svg($ticket->getCode()),
        ];
    }

    /**
     * @return list<array{part: string|null, times: int|null, per: string, from: \DateTimeImmutable|null, until: \DateTimeImmutable|null}> the part without a name when there is one
     */
    private static function opens(Ticket $ticket): array
    {
        $isOne = \count($ticket->getOccasion()->getParts()) === 1;
        $access = array_merge(...array_map(static fn (Kind $kind): array => $kind->getAccess(), $ticket->getKinds()));

        return array_values(array_map(static fn (Access $one): array => [
            'part' => $isOne ? null : $one->getPart()->getName(),
            'times' => $one->getTimes(),
            'per' => $one->getPer()->value,
            'from' => $one->getPart()->getFrom(),
            'until' => $one->getPart()->getUntil(),
        ], $access));
    }
}
