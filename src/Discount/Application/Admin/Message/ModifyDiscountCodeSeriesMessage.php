<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Message;

use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeSeriesInput;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;

/**
 * Changes apply to all its codes. The handler returns the series.
 *
 * @internal
 */
final readonly class ModifyDiscountCodeSeriesMessage
{
    public function __construct(
        public string $uuid,
        public DiscountCodeSeriesInput $input,
        public DiscountTermsInput $terms,
    ) {
    }
}
