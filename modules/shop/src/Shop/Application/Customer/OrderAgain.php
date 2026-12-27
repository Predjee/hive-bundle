<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * What to post, and where, to put an earlier order in the cart.
 *
 * @api
 */
final readonly class OrderAgain
{
    /**
     * @param array<string, int> $units by item id, posted as `units[…]`
     */
    public function __construct(
        public string $url,
        public array $units,
    ) {
    }
}
