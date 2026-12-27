<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * One way a service can send a parcel, such as `postnl:standard`.
 *
 * @api
 */
final readonly class ShippingOption
{
    /**
     * @param string $code          what a delivery method stores, so it must not change; at most 150 characters
     * @param string $label         for editors
     * @param bool   $toPickupPoint whether the customer chooses where to collect it
     */
    public function __construct(
        public string $code,
        public string $label,
        public bool $toPickupPoint = false,
    ) {
    }
}
