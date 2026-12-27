<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

/**
 * The view chips over the list of orders, each with a count; the request names one as `?chip=`.
 *
 * @internal
 */
enum OrderListView: string
{
    /**
     * Paid, and the customer has nothing yet.
     */
    case ToDo = 'to_do';
    case Unpaid = 'unpaid';
    case Ready = 'ready';
    case Done = 'done';
    case All = 'all';

    public function label(): string
    {
        return 'yiggle_hive.shop.orders.chip.' . $this->value;
    }
}
