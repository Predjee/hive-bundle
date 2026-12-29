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

    case AlreadyIn = 'already_in';

    case Blocked = 'blocked';

    case Cancelled = 'cancelled';

    case TooEarly = 'too_early';

    case TooLate = 'too_late';

    /**
     * Of something else, or no ticket at all.
     */
    case Unknown = 'unknown';
}
