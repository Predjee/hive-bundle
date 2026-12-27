<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Domain\ReturnState;

/**
 * Goods of an order come back: once when it is announced, and again when they arrive, when it is settled or when it is called off.
 *
 * @api
 */
final readonly class ReturnChangedEvent
{
    /**
     * @param string          $number as the customer knows it, such as `7K3M-Q2XA-R1`
     * @param array<int, int> $units  by the id of the order line: what was announced, and what arrived once it did
     */
    public function __construct(
        public OrderInterface $order,
        public string $number,
        public ReturnState $state,
        public array $units,
    ) {
    }
}
