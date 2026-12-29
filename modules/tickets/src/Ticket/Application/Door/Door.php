<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Admin\Message\LetIn;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketCode;
use Yiggle\Hive\Ticket\Domain\Visit;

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
        private OccasionRepositoryInterface $occasions,
        private TicketRepositoryInterface $tickets,
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    public function show(LetIn $shown): DoorAnswer
    {
        $part = $this->occasions->find($shown->occasionId)?->part($shown->partId);
        $ticket = $this->tickets->ofCode(TicketCode::written($shown->shown)) ?? $this->tickets->find($shown->shown);
        if ($part === null || $ticket === null || $ticket->getOccasion() !== $part->getOccasion()) {
            return new DoorAnswer(Admission::Unknown);
        }
        $now = $this->clock->now();
        $at = $shown->visit->at;
        $came = $at !== null && $at < $now && $at > $now->modify(self::LATE) ? $at->setTimezone($now->getTimezone()) : $now;
        $visit = new Visit($came, $this->day->of($came), $shown->visit->by, $shown->visit->id, $shown->visit->anyway, $shown->visit->out);

        return $this->tickets->change($ticket, static fn (Ticket $ticket): DoorAnswer => new DoorAnswer($ticket->show($part, $visit, $now), $ticket));
    }
}
