<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Domain\Model;

/**
 * @internal
 */
enum AccountKeyKind: string
{
    case Link = 'link';
    case Visit = 'visit';
}
