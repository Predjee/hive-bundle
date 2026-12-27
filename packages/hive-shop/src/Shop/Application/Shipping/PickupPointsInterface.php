<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * Next to {@see ShippingServiceInterface}, for a service that knows where customers can collect a parcel, such as a shop or a locker.
 *
 * @api
 */
interface PickupPointsInterface
{
    /**
     * The nearest first. Asked while a customer waits, so answer within a few seconds or throw.
     *
     * @param string $option the code of the shipping option that brings it there
     *
     * @return list<PickupPoint>
     *
     * @throws ShippingFailed
     */
    public function pickupPoints(string $option, PickupPointSearch $search): array;
}
