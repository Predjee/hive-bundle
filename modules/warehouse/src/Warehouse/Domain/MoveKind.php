<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain;

/**
 * Why goods moved.
 *
 * @internal
 */
enum MoveKind: string
{
    case Received = 'received';
    case PutAway = 'put_away';
    case Moved = 'moved';
    case Counted = 'counted';
    case Sent = 'sent';
    case Returned = 'returned';
}
