<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * Whether somebody heard the news.
 *
 * @internal
 */
enum ToldState: string
{
    case Waiting = 'waiting';

    case Told = 'told';

    /**
     * Their form asks for no address.
     */
    case NoAddress = 'no_address';
}
