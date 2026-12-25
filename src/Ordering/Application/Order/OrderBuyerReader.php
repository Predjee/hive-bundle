<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderBuyer;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Tax\Application\CustomerTaxProfileReader;
use Yiggle\Hive\Tax\Application\FormSales;

/**
 * Only the answers the customer could see count, so a hidden field never makes a buyer a business.
 *
 * @internal
 */
final readonly class OrderBuyerReader
{
    public function __construct(
        private FormSales $sales,
        private ConditionEvaluatorInterface $conditions,
        private PaymentMethodChoice $paymentMethods,
        private CustomerTaxProfileReader $customers = new CustomerTaxProfileReader(),
        private BillingDetailsReader $billing = new BillingDetailsReader(),
        private DeliveryAddressReader $delivery = new DeliveryAddressReader(),
    ) {
    }

    public function read(SubmissionInterface $submission): OrderBuyer
    {
        $form = $submission->getForm();
        $data = $this->conditions->visibleFields($form, $submission->getData())->filter($submission->getData());
        $customer = $this->customers->read($form, $this->sales->of($form), $data);

        return new OrderBuyer(
            $customer,
            $this->billing->read($form, $data, $customer->business),
            $this->paymentMethods->chosen($form, $submission->getData()),
            $this->delivery->read($form, $data),
        );
    }
}
