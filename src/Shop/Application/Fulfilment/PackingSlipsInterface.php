<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * The page that goes in the box with the goods, a sheet per order.
 *
 * @api
 *
 * @use-only
 */
interface PackingSlipsInterface
{
    /**
     * @param list<OrderInterface> $orders one with nothing to send is left out
     *
     * @return string|null HTML to print, null when none holds anything to send
     */
    public function page(array $orders): ?string;
}
