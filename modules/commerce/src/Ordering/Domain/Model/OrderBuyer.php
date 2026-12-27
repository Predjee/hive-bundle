<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;

/**
 * Who placed an order and how they chose to pay, as the submission answered it.
 *
 * @internal
 */
final readonly class OrderBuyer
{
    public function __construct(
        public CustomerTaxProfile $customer = new CustomerTaxProfile(),
        public BillingDetails $billing = new BillingDetails(),
        public OrderPaymentMethod $paymentMethod = OrderPaymentMethod::Online,
        public DeliveryAddress $delivery = new DeliveryAddress(),
    ) {
    }
}
