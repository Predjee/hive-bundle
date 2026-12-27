<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

/**
 * Which day an order counts on. Sellers account for VAT by the one or the other, and Hive does not decide which.
 *
 * @internal
 */
enum SalesBasis: string
{
    case Paid = 'paid';

    /**
     * The day it was placed, also of an order that is still to be paid by transfer or by hand.
     */
    case Placed = 'placed';
}
