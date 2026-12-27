<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

/**
 * An order goes with a label of its shipping service.
 *
 * @internal
 */
final readonly class ShipOrderMessage
{
    /**
     * @param array<int, int>|null $units by the id of the order line, null for everything that is left
     */
    public function __construct(
        public string $orderId,
        public ?array $units,
        public bool $restFollows,
        public bool $tellCustomer,
    ) {
    }
}
