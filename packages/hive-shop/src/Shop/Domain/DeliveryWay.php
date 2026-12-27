<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * @api
 */
enum DeliveryWay: string
{
    case Send = 'send';
    case PickUp = 'pick_up';
}
