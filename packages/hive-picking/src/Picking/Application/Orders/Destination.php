<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * Who gets an order, and how.
 *
 * @api
 */
final readonly class Destination
{
    /**
     * @param list<string> $address     line by line, for the packing slip
     * @param string|null  $method      as the customer chose it
     * @param string|null  $service     what makes the label; null when nobody does
     * @param bool         $isCollected the customer comes for it, so there is nothing to send
     */
    public function __construct(
        public ?string $customer = null,
        public array $address = [],
        public ?string $method = null,
        public ?string $service = null,
        public bool $isCollected = false,
    ) {
    }
}
