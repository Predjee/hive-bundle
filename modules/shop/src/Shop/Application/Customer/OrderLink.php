<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * @api
 */
final readonly class OrderLink
{
    public function __construct(
        public string $url,
        public string $label,
    ) {
    }
}
