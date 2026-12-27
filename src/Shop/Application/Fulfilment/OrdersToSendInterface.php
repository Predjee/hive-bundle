<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

/**
 * What the shop still has to get to its customers, for a warehouse: a list of orders and what is left of each.
 *
 * @api
 *
 * @use-only
 */
interface OrdersToSendInterface
{
    /**
     * Orders that may go out now, the oldest first: paid, free, or sent before the money of a transfer is in.
     *
     * @return list<OrderToSend>
     */
    public function waiting(int $limit): array;

    /**
     * @param list<string> $orderIds
     *
     * @return array<string, OrderToSend> by order; one that is sent, cancelled or paid back in the meantime is left out
     */
    public function ofOrders(array $orderIds): array;
}
