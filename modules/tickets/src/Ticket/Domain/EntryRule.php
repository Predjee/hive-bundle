<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * How often one ticket lets somebody in.
 *
 * @api
 */
enum EntryRule: string
{
    case Once = 'once';

    case Daily = 'daily';

    case Always = 'always';

    /**
     * A ticket has one entry per slot, whichever door it is shown at.
     *
     * @param string $day such as `2027-05-18`
     */
    public function slot(string $day, \DateTimeImmutable $at): string
    {
        return match ($this) {
            self::Once => 'once',
            self::Daily => $day,
            self::Always => $day . ' ' . $at->format('H:i'),
        };
    }
}
