<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\DeliveryWay;

/**
 * An order with goods that still have to go out.
 *
 * @api
 */
final readonly class OrderToSend
{
    /**
     * @param string|null         $method the name of the delivery method as the customer chose it
     * @param string              $locale the language of the order
     * @param list<LineToSend> $goods  what is left; never empty
     */
    public function __construct(
        public OrderInterface $order,
        public DeliveryWay $way,
        public ?string $method,
        public string $locale,
        public array $goods,
    ) {
    }

    public function id(): string
    {
        return $this->order->getId();
    }

    public function reference(): string
    {
        return $this->order->getSubmission()->getReference();
    }

    public function customer(): ?string
    {
        return $this->order->getCustomer()->companyName ?? $this->order->getBilling()->name;
    }

    public function units(): int
    {
        return array_sum(array_column($this->goods, 'units'));
    }
}
