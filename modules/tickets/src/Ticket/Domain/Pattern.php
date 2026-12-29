<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * The usual ways an event works, to start one with.
 *
 * @internal
 */
enum Pattern: string
{
    case Once = 'once';

    case Daily = 'daily';

    case Always = 'always';
}
