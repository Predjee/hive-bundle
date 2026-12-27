<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Money an editor recorded as received for an order paid outside the site, such as a bank transfer. Dispatched
 * synchronously once per received amount, after it is stored and before `OrderPaidEvent` when it pays the order in
 * full. A settled difference or money paid back is no payment received.
 *
 * @api
 */
final readonly class OrderPaymentReceivedEvent
{
    public function __construct(
        public OrderInterface $order,
        public string $paymentId,
        public Money $amount,
        public \DateTimeImmutable $receivedOn,
    ) {
    }
}
