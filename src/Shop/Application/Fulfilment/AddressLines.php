<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * Where an order goes, as it is written on a parcel.
 *
 * @internal
 */
final readonly class AddressLines
{
    /**
     * @return list<string>
     */
    public static function of(OrderInterface $order, string $locale): array
    {
        $delivery = $order->getDeliveryAddress();
        $billing = Order::of($order)->getBilling();
        $country = $delivery->country ?? $order->getCustomer()->country;
        $lines = $delivery === null
            ? [$order->getCustomer()->companyName, $billing->name, $billing->street, trim($billing->postalCode . ' ' . $billing->city)]
            : [$delivery->name ?? $billing->name, $delivery->street, trim($delivery->postalCode . ' ' . $delivery->city)];
        $lines[] = $country === null || ! Countries::exists($country) ? null : Countries::getName($country, $locale);

        return array_values(array_filter($lines));
    }
}
