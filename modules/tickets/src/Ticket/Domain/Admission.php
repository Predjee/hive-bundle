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
     * They went out, or finished.
     */
    case Goodbye = 'goodbye';

    /**
     * Shown on the way out, by somebody who was not in.
     */
    case NotIn = 'not_in';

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
     * Whoever stands at the door may let somebody pass all the same. Not with a ticket that somebody stopped on purpose.
     */
    public function mayBeOverruled(): bool
    {
        return \in_array($this, [self::NotIn, self::AlreadyIn, self::UsedUp, self::NotIncluded, self::TooEarly, self::TooLate], true);
    }
}
