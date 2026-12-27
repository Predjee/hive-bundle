<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * A shipping service that makes labels for the way back too. Implement it beside {@see ShippingServiceInterface}.
 *
 * @api
 */
interface ReturnLabelsInterface
{
    /**
     * The ways a customer of this account can send something back.
     *
     * @return list<ShippingOption>
     *
     * @throws ShippingFailed
     */
    public function returnOptions(): array;

    /**
     * @param Shipment $shipment from the customer to the shop
     *
     * @throws ShippingFailed with a reason an editor can do something with
     */
    public function returnLabel(Shipment $shipment): ShippingLabel;

    /**
     * The customer keeps the goods after all. One that is under way stays; nothing has to be thrown for it.
     *
     * @param string $reference of the label
     */
    public function cancelReturn(string $reference): void;
}
