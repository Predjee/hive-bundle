<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

/**
 * How the customer pays: online through a payment provider, or later, by bank transfer or by hand, as an editor
 * records.
 *
 * @api
 */
enum OrderPaymentMethod: string
{
    case Online = 'online';
    case Offline = 'offline';
}
