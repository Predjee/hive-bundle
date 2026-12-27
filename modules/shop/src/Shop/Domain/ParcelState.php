<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * Where a parcel is, as far as the service that made its label tells.
 *
 * @api
 */
enum ParcelState: string
{
    /**
     * There is a label; the carrier has not seen the parcel yet.
     */
    case Announced = 'announced';
    case Underway = 'underway';
    case AtPickupPoint = 'at_pickup_point';
    case Delivered = 'delivered';

    /**
     * It could not be delivered, or comes back.
     */
    case Problem = 'problem';
}
