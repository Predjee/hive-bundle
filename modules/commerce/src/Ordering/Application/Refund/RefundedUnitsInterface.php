<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What a customer got the money back for, so nobody sends it, and how much.
 *
 * @api
 *
 * @use-only
 */
interface RefundedUnitsInterface
{
    /**
     * @return array<int, int> units by the id of the order line, including a refund that is still on its way
     */
    public function of(OrderInterface $order): array;

    /**
     * For many orders at once.
     *
     * @param list<OrderInterface> $orders
     *
     * @return array<string, array<int, int>> units by line, by order; orders without a refund are left out
     */
    public function ofOrders(array $orders): array;

    /**
     * Of the money of the order itself, once it went back; null when none did.
     */
    public function amountOf(OrderInterface $order): ?Money;
}
