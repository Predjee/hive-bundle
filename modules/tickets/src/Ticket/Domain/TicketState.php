<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * @api
 */
enum TicketState: string
{
    case Valid = 'valid';

    /**
     * By hand, such as for one of a group that does not come.
     */
    case Blocked = 'blocked';

    /**
     * With the registration, or because all the money went back.
     */
    case Cancelled = 'cancelled';
}
