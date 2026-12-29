<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * What the number of times counts for.
 *
 * @api
 */
enum Period: string
{
    case Total = 'total';

    case Day = 'day';
}
