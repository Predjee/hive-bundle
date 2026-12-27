<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * What is in a box that goes out, and what whoever packed it chose.
 *
 * @api
 */
final readonly class PackedBox
{
    /**
     * @param non-empty-array<int|string, int> $units      by the id of the line; PHP makes a number of one that looks like it
     * @param bool                         $isComplete nothing of the order is left to send
     * @param bool                         $withLabel  the label is made by the shipping service the order names
     */
    public function __construct(
        public array $units,
        public bool $isComplete,
        public ?string $trackingUrl = null,
        public bool $tellCustomer = true,
        public bool $withLabel = false,
    ) {
    }
}
