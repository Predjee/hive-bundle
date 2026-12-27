<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * A parcel that needs a label.
 *
 * @api
 */
final readonly class Shipment
{
    /**
     * @param string      $reference   the same when the same parcel is tried again, so a service that knows it can give the label it made before
     * @param string      $option      the code of the shipping option
     * @param string|null $pickupPoint the id of the point the customer chose
     */
    public function __construct(
        public string $reference,
        public string $option,
        public ShippingAddress $from,
        public ShippingAddress $to,
        public ParcelContents $contents,
        public ?string $pickupPoint = null,
    ) {
    }
}
