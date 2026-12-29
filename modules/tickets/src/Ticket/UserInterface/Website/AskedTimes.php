<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Website;

use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * The times of a day that somebody asked for, to come then instead.
 *
 * @internal
 */
final readonly class AskedTimes
{
    /**
     * @param list<TimeSlot> $times
     */
    public function __construct(
        public Ticket $ticket,
        public string $day,
        public array $times,
        public ?Part $part = null,
    ) {
    }
}
