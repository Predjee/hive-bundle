<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * Whom news is for.
 *
 * @internal
 */
final readonly class Reach
{
    /**
     * @param int $registrations each of which gets one mail
     * @param int $unknown       tickets that were sold at the door, to somebody without an address
     * @param int $worthMinor    what those with a registration cost, before discounts
     */
    public function __construct(
        public int $registrations,
        public int $tickets,
        public int $unknown,
        public int $worthMinor,
    ) {
    }
}
