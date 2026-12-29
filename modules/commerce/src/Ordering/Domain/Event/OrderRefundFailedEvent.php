<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;

/**
 * The payment provider refused a refund, at once or days later, so the customer has no money yet. Dispatched synchronously, once per refund.
 *
 * @api
 */
final readonly class OrderRefundFailedEvent
{
    public function __construct(
        public OrderInterface $order,
        public RefundInterface $refund,
    ) {
    }
}
