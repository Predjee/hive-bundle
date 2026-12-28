<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;

/**
 * Where an order goes, and whether that can still be corrected: a customer calls about a wrong house number.
 *
 * @internal
 */
final class OrderAddress
{
    private function __construct()
    {
    }

    public static function canChange(OrderInterface $order, Fulfilment $fulfilment): bool
    {
        return $fulfilment->getWay() === DeliveryWay::Send && $fulfilment->getState() === FulfilmentState::Open && ! OrderProgress::hasEnded($order);
    }

    public static function of(OrderInterface $order): DeliveryAddress
    {
        $billing = $order->getBilling();
        $customer = $order->getCustomer();

        return $order->getDeliveryAddress() ?? new DeliveryAddress(Joined::with(', ', [$customer->companyName, $billing->name]) ?: null, $billing->street, $billing->postalCode, $billing->city, $customer->country);
    }
}
