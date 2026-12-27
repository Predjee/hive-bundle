<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Message;

use Yiggle\Hive\Discount\Application\Admin\Input\DiscountCodeInput;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;

/**
 * The handler returns the new code.
 *
 * @internal
 */
final readonly class CreateDiscountCodeMessage
{
    public function __construct(
        public DiscountCodeInput $input,
        public DiscountTermsInput $terms,
    ) {
    }
}
