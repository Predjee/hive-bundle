<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Places;

use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * What cannot go away: somebody has a ticket for it, or is paying for one.
 *
 * @internal
 */
final readonly class InUse
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private OccasionRepositoryInterface $occasions,
        private PlacesLeft $places,
    ) {
    }

    /**
     * @return array<string, true> by the id of a kind, a part or a time
     */
    public function of(Occasion $occasion): array
    {
        return $this->tickets->inUse($occasion) + array_fill_keys($this->occasions->ofThese($occasion, array_map(strval(...), array_keys($this->places->taken($occasion)))), true);
    }
}
