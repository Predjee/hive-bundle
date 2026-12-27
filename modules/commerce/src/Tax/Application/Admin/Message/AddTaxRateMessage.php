<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Admin\Message;

use Yiggle\Hive\Tax\Application\Admin\Input\AddTaxRateInput;

/**
 * @internal
 */
final readonly class AddTaxRateMessage
{
    public function __construct(
        public AddTaxRateInput $input,
        public ?int $userId = null,
    ) {
    }
}
