<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;

/**
 * Who placed an order and how they chose to pay, as the submission answered it.
 *
 * @internal
 */
final readonly class OrderBuyer
{
    public function __construct(
        public CustomerTaxProfile $customer,
        public BillingDetails $billing,
        public OrderPaymentMethod $paymentMethod,
    ) {
    }
}
