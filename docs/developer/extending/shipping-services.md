# Shipping services

> **Who is this for:** developers who connect a carrier, or a service that knows many.
> **What you will know:** how Hive asks for a label, how customers choose a pick-up point, and how you tell what happens to a parcel.

Hive decides when a parcel goes and what is in it, keeps the label and the tracking link with it, and mails the customer. The service makes the label. Sendcloud is done for
you by [`yiggle/hive-sendcloud`](../../../packages/hive-sendcloud/README.md), which is also the example to copy for a service with many carriers.
[`yiggle/hive-dhl`](../../../packages/hive-dhl/README.md) is the one for a carrier itself.

| `@api` type in `Shop\Application\Shipping` | Role |
|-------------|------|
| `ShippingServiceInterface` | Implement it: the ways to send, a label, and calling it off. |
| `PickupPointsInterface` | Implement it too when customers can collect a parcel somewhere. |
| `ReturnLabelsInterface` | Implement it too when you make labels for [what customers send back](../../user/returns.md): the ways back, a label from the customer to the shop, and calling it off. |
| `ParcelNewsInterface` | Call it when the service tells where a parcel is. |
| `LabelledParcelsInterface` | Call it to send an order with a label from your own screen or command. |
| `ShippingFailed` | Throw it with a reason an editor can do something with. |

```php
// src/Shipping/BikeCouriers.php
<?php

declare(strict_types=1);

namespace App\Shipping;

use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Domain\ShippingLabel;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServiceInterface;

final readonly class BikeCouriers implements ShippingServiceInterface
{
    public function __construct(
        private CourierApi $api,
    ) {
    }

    public function name(): string
    {
        return 'Bike couriers';
    }

    public function options(): array
    {
        return [new ShippingOption('same_day', 'Same day'), new ShippingOption('evening', 'In the evening')];
    }

    public function label(Shipment $shipment): ShippingLabel
    {
        $ride = $this->api->book($shipment->option, $shipment->to->street, $shipment->to->postalCode, $shipment->reference);
        if ($ride === null) {
            throw new ShippingFailed($this->name(), 'no courier rides to this postal code.');
        }

        return new ShippingLabel($ride->id, $ride->labelPng, trackingNumber: $ride->id, trackingUrl: $ride->url);
    }

    public function cancel(string $reference): void
    {
        $this->api->cancel($reference);
    }
}
```

The class is found by itself, and its options show under *Shop > Delivery*. Several services can be there at once.

- **`options()`** is kept for an hour. When it throws, what was chosen before stays.
- **`label()`** is called while an editor waits. When Hive cannot finish afterwards, it calls `cancel()`.
- **`$shipment->reference`** is the same when the same parcel is tried again. Pass it on when the service can recognise it, so nobody pays for two labels.
- **A label as PNG** prints together with others, one per sheet. A PDF opens by itself.
- **The weight** is 0 when the catalogue does not know it. Send a weight of your own then.

```mermaid
sequenceDiagram
    actor Customer
    actor Editor
    participant Hive
    participant You as Your service class
    participant Carrier
    Customer->>Hive: address, in the checkout
    Hive->>You: pick-up points near it
    You-->>Customer: shops and lockers to choose
    Editor->>Hive: Mark as sent…
    Hive->>You: label(shipment)
    You->>Carrier: book it
    alt refused
        You-->>Editor: ShippingFailed, with the reason
    else booked
        You-->>Hive: ShippingLabel, with the tracking link
        Hive-->>Customer: mail with the link
    end
    Carrier->>You: under way, delivered
    You->>Hive: ParcelNewsInterface
```

## Pick-up points

`pickupPoints()` gives the nearest points to an address, for an option made with `toPickupPoint: true`. Each is a choice in the checkout, with the price of its delivery method.
Answer within a few seconds: a customer waits. The points near an address are kept for an hour. The chosen one comes back as `$shipment->pickupPoint`.

## Where a parcel is

```php
$this->news->tell('Bike couriers', $webhook->rideId, ParcelState::Delivered, $webhook->at);
```

`$this->news` is a `ParcelNewsInterface`, and the reference is the one you gave the label. Older news than Hive knows changes nothing. The order and the customer's account show it, and
your own code hears of it with `Shop\Domain\Event\ParcelStateChangedEvent`.

## Test it

`ShippingFunctionalTest` in the bundle shows what a service has to stand: a refusal, no answer, a parcel that is taken back, and news that arrives in the wrong order.
