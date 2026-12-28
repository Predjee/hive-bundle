<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\HiveMyParcel\Client\MyParcelClient;

/**
 * What a delivery method stores, such as `postnl:signed`.
 *
 * @internal
 */
final readonly class ShippingCode
{
    public function __construct(
        public Carrier $carrier,
        public Way $way,
    ) {
    }

    /**
     * @throws ShippingFailed
     */
    public static function of(string $code): self
    {
        [$name, $way] = [...explode(':', $code, 2), ''];
        $carrier = Carrier::tryFrom($name);
        $way = Way::tryFrom($way);
        if ($carrier === null || $way === null) {
            throw MyParcelClient::failed(\sprintf('it cannot send "%s". Choose another at the delivery method.', $code));
        }

        return new self($carrier, $way);
    }

    public function option(): ShippingOption
    {
        return new ShippingOption($this->carrier->value . ':' . $this->way->value, $this->carrier->label() . ', ' . $this->way->label(), $this->way === Way::Pickup);
    }
}
