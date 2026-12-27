<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * An order line source that knows which kinds of tax its goods carry, so an administrator is told when the country has no
 * rate for one. Of a source that does not say, only the standard rate is checked.
 *
 * @api
 */
interface TaxedOrderLinesInterface extends OrderLineSourceInterface
{
    /**
     * @return list<TaxCategory> of everything it sells, not of what is in the cart
     */
    public function taxCategories(): array;
}
