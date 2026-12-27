<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * What a customer got the money back for, so nobody sends it.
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
}
