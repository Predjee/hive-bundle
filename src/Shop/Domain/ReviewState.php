<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * @internal
 */
enum ReviewState: string
{
    /**
     * Nobody read it yet.
     */
    case Waiting = 'waiting';
    case Shown = 'shown';
    case Hidden = 'hidden';
}
