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
     * @param array<string, array<string, int>|null> $boxes by order the units that are in its box, by the ids of the
     *                                                      lines; null while it is not picked, so everything that is left
     *
     * @return string|null HTML to print, a sheet per order
     */
    public function packingSlips(array $boxes): ?string;

    /**
     * Of a box that was packed.
     */
    public function label(string $orderId): ?BoxLabel;
}
