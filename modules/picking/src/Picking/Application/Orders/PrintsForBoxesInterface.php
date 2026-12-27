<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * For orders with papers of their own. Without it a box gets a plain packing slip.
 *
 * @api
 */
interface PrintsForBoxesInterface extends OrdersToPickInterface
{
    /**
     * @param list<string> $orderIds
     *
     * @return string|null HTML to print, a sheet per order
     */
    public function packingSlips(array $orderIds): ?string;

    /**
     * Of a box that was packed.
     */
    public function label(string $orderId): ?BoxLabel;
}
