<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * Whether a consumer may send an item back without a reason. The law names what is excluded, such as something made to
 * order; the editor says so per product.
 *
 * @internal
 */
enum WithdrawalRight: string
{
    case Allowed = 'allowed';
    case Excluded = 'excluded';
}
