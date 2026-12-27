<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * A carrier, or a service that knows many, which makes the label of a parcel. Implement it and it is offered on every delivery method;
 * several can be there at once. Autoconfigured services are tagged.
 *
 * Give the price, the choice and the handling to Hive: it asks for a label when an editor sends an order, keeps the label and the tracking
 * link with the parcel and mails the customer. Tell what happens to the parcel afterwards through {@see ParcelNewsInterface}.
 *
 * @api
 */
#[AutoconfigureTag]
interface ShippingServiceInterface
{
    /**
     * As editors know it, such as `Sendcloud`. Delivery methods store it, so it must not change.
     */
    public function name(): string;

    /**
     * The ways this account can send a parcel. Asked when somebody edits a delivery method, and kept for an hour.
     *
     * @return list<ShippingOption>
     *
     * @throws ShippingFailed
     */
    public function options(): array;

    /**
     * Announces the parcel to the carrier and gives its label.
     *
     * @throws ShippingFailed with a reason an editor can do something with
     */
    public function label(Shipment $shipment): ShippingLabel;

    /**
     * The parcel does not go after all. One that is under way stays; nothing has to be thrown for it.
     *
     * @param string $reference of the label
     */
    public function cancel(string $reference): void;
}
