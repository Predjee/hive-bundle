<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * Whether people are scanned when they go as well.
 *
 * @api
 */
enum Leaving: string
{
    /**
     * Nobody looks who goes.
     */
    case Free = 'free';

    /**
     * They go out and may come back in the same day: a park, a festival. A ticket that is inside does not come in again.
     */
    case Return = 'return';

    /**
     * They start and finish: a walk, a race. Who has not finished is still on the way.
     */
    case Finish = 'finish';
}
