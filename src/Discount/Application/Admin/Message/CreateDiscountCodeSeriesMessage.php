<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Message;

use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeSeriesInput;

/**
 * The handler returns the new series.
 *
 * @internal
 */
final readonly class CreateDiscountCodeSeriesMessage
{
    public function __construct(
        public DiscountCodeSeriesInput $input,
    ) {
    }
}
