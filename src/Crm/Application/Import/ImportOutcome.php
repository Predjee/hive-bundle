<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Import;

/**
 * What became of one row.
 *
 * @internal
 */
enum ImportOutcome: string
{
    case Added = 'added';
    /**
     * Known already; what was empty is filled in.
     */
    case Completed = 'completed';
    case Known = 'known';
    /**
     * Without an email address nobody can tell who it is.
     */
    case NoEmail = 'no_email';
}
