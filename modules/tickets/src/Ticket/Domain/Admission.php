<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * What the door says to a ticket.
 *
 * @api
 */
enum Admission: string
{
    case Welcome = 'welcome';

    /**
     * Their one time, or their one time today.
     */
    case AlreadyIn = 'already_in';

    /**
     * All the times it was for.
     */
    case UsedUp = 'used_up';

    /**
     * A ticket for something else here, such as another day of the festival.
     */
    case NotIncluded = 'not_included';

    case Blocked = 'blocked';

    case Cancelled = 'cancelled';

    case TooEarly = 'too_early';

    case TooLate = 'too_late';

    /**
     * Of another event, or no ticket at all.
     */
    case Unknown = 'unknown';

    /**
     * Whoever stands at the door may let somebody in all the same. Not with a ticket that somebody stopped on purpose.
     */
    public function mayBeOverruled(): bool
    {
        return \in_array($this, [self::AlreadyIn, self::UsedUp, self::NotIncluded, self::TooEarly, self::TooLate], true);
    }
}
