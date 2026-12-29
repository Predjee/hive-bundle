<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * What happened to the money of a ticket for something that is called off.
 *
 * @internal
 */
enum MoneyBack: string
{
    /**
     * It was free, it was not paid, or it is not given back.
     */
    case Nothing = 'nothing';

    /**
     * The payment provider works on it.
     */
    case OnItsWay = 'on_its_way';

    case Done = 'done';

    /**
     * Paid by bank or in cash, so the organiser pays it back by hand.
     */
    case ByHand = 'by_hand';

    case Failed = 'failed';
}
