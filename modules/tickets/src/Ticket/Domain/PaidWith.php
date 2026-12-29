<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * How somebody paid at the door.
 *
 * @api
 */
enum PaidWith: string
{
    case Cash = 'cash';

    /**
     * On a machine of the organiser; Hive does not talk to it.
     */
    case Card = 'card';

    case Free = 'free';
}
