<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * An order as it is now, so a system that missed a change still ends up right. The amounts are final: hand them over, never
 * calculate them again.
 *
 * @api
 */
final readonly class OutgoingOrder
{
    /**
     * @param Money $refunded what went back to the customer so far
     */
    public function __construct(
        public OrderInterface $order,
        public OutgoingBuyer $buyer,
        public Money $refunded,
    ) {
    }

    /**
     * Unique and never changes: what to look the order up by.
     */
    public function id(): string
    {
        return $this->order->getId();
    }

    /**
     * What the customer sees in mails, and refers to.
     */
    public function number(): string
    {
        return $this->order->getSubmission()->getReference();
    }

    public function state(): OrderState
    {
        return $this->order->getState();
    }

    /**
     * Where the goods go: the address given for them, else the buyer's own.
     */
    public function deliverTo(): DeliveryAddress
    {
        $buyer = $this->buyer;

        return $this->order->getDeliveryAddress() ?? new DeliveryAddress($buyer->name, $buyer->street, $buyer->postalCode, $buyer->city, $buyer->country);
    }
}
