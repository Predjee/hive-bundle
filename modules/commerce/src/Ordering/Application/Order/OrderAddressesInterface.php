<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * Corrects where the goods of an order go. What it was billed to stays. Whether the goods can still go elsewhere is for the caller to know.
 *
 * @api
 * @use-only
 */
interface OrderAddressesInterface
{
    public function correct(OrderInterface $order, DeliveryAddress $address): void;
}
