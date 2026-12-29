<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketCode;

/**
 * Lets people in.
 *
 * @internal
 */
final readonly class Door
{
    /**
     * How long a phone without a connection may keep what it scanned.
     */
    private const string LATE = '-2 days';

    public function __construct(
        private TicketRepositoryInterface $tickets,
        private TicketTermsRepositoryInterface $terms,
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string                  $shown the code of the ticket, or its id when somebody was found by name
     * @param \DateTimeImmutable|null $at    when they came, for a phone that could not say so at once
     */
    public function show(string $formUuid, string $shown, ?\DateTimeImmutable $at, ?int $by): DoorAnswer
    {
        $ticket = $this->tickets->ofCode(TicketCode::written($shown)) ?? $this->tickets->find($shown);
        $terms = $this->terms->ofForm($formUuid);
        if ($terms === null || $ticket === null || $ticket->getFormUuid() !== $formUuid) {
            return new DoorAnswer(Admission::Unknown);
        }
        $now = $this->clock->now();
        $came = $at !== null && $at < $now && $at > $now->modify(self::LATE) ? $at->setTimezone($now->getTimezone()) : $now;

        return $this->tickets->change($ticket, fn (Ticket $ticket): DoorAnswer => new DoorAnswer($ticket->comeIn($terms, $this->day->of($came), $came, $by, $now), $ticket));
    }
}
