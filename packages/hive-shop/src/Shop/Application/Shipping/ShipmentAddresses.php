<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Review\Reviewer;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who sends a parcel and who gets it.
 *
 * @internal
 */
final readonly class ShipmentAddresses
{
    private const int MAX_PHONE_LENGTH = 30;

    public function __construct(
        private BusinessProfileInterface $business,
        private Reviewer $customer,
    ) {
    }

    /**
     * @throws FulfilmentNotPossible when the business settings do not say where the shop is
     */
    public function from(): ShippingAddress
    {
        $seller = $this->business->address();
        if ($seller->street === null || $seller->postalCode === null || $seller->city === null) {
            throw FulfilmentNotPossible::noSender();
        }

        return new ShippingAddress($seller->companyName ?? $seller->street, $seller->street, $seller->postalCode, $seller->city, $seller->country, new ShippingContact($seller->companyName, $this->business->email()));
    }

    /**
     * @throws FulfilmentNotPossible when the customer was not asked for an address
     */
    public function to(OrderInterface $order): ShippingAddress
    {
        $billing = $order->getBilling();
        $address = $order->getDeliveryAddress() ?? new DeliveryAddress($billing->name, $billing->street, $billing->postalCode, $billing->city, $order->getCustomer()->country);
        $name = $address->name ?? $billing->name ?? $order->getCustomer()->companyName;
        if ($name === null || $address->street === null || $address->postalCode === null || $address->city === null) {
            throw FulfilmentNotPossible::noAddress();
        }
        $submission = $order->getSubmission();

        return new ShippingAddress(
            $name,
            $address->street,
            $address->postalCode,
            $address->city,
            $address->country ?? $order->getCustomer()->country ?? $this->business->country(),
            // The company is where the bill goes; elsewhere it may be unknown.
            new ShippingContact($order->getDeliveryAddress() === null ? $order->getCustomer()->companyName : null, $this->customer->email($submission), self::phone($submission)),
        );
    }

    private static function phone(SubmissionInterface $submission): ?string
    {
        $answers = $submission->getData();
        foreach ($submission->getForm()->getSteps() as $step) {
            $field = array_find($step->getStepFields(), static fn (StepField $one): bool => $one->getField()->getType() === CoreFieldType::TEL);
            $answer = $field === null ? null : $answers[$step->getUuid()][$field->getField()->getName()] ?? null;
            if (\is_string($answer) && trim($answer) !== '') {
                return mb_substr(trim($answer), 0, self::MAX_PHONE_LENGTH);
            }
        }

        return null;
    }
}
