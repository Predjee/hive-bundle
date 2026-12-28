<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPayment;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPaymentKind;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Tax\Domain\Model\TaxRateEntry;
use Yiggle\Hive\Tax\Domain\Model\TaxRatePercentage;

/**
 * Carries id and title instead of the entity, so the entry outlives what it describes.
 *
 * @internal
 */
final readonly class OrderingActivity
{
    public const string SHOP_SETTINGS_ID = 'shop';

    public const string TAX_RATE = 'taxRate';

    /**
     * @param array<string, mixed> $context stored with the entry, such as the old and new values of a change
     */
    private function __construct(
        public OrderingActivityType $type,
        public string $uuid,
        public string $title,
        public array $context = [],
    ) {
    }

    /**
     * Titled with its form, like the other changes to a submission.
     */
    public static function refunded(RefundInterface $refund): self
    {
        $submission = $refund->getOrder()->getSubmission();

        return new self(OrderingActivityType::SubmissionRefunded, $submission->getUuid(), $submission->getForm()->getTitle(), [
            'refundId' => $refund->getId(),
            'amountMinor' => $refund->getAmountMinor(),
            'currency' => $refund->getAmount()->currency,
        ]);
    }

    /**
     * Without the addresses: the log outlives what it is about.
     */
    public static function addressChanged(OrderInterface $order): self
    {
        return self::ofOrder(OrderingActivityType::OrderAddressChanged, $order);
    }

    public static function invoiceCorrected(OrderInterface $order, string $number): self
    {
        return self::ofOrder(OrderingActivityType::InvoiceCorrected, $order, [
            'invoice' => $number,
        ]);
    }

    /**
     * @param array<string, string> $context
     */
    private static function ofOrder(OrderingActivityType $type, OrderInterface $order, array $context = []): self
    {
        $submission = $order->getSubmission();

        return new self($type, $submission->getUuid(), $submission->getForm()->getTitle(), [
            'orderId' => $order->getId(),
        ] + $context);
    }

    public static function paymentRecorded(ReceivedPayment $payment): self
    {
        return self::ofPayment(match ($payment->getKind()) {
            ReceivedPaymentKind::Received => OrderingActivityType::PaymentReceived,
            ReceivedPaymentKind::Difference => OrderingActivityType::PaymentDifferenceSettled,
            ReceivedPaymentKind::PaidBack => OrderingActivityType::OverpaymentPaidBack,
        }, $payment);
    }

    public static function paymentReceiptUndone(ReceivedPayment $payment): self
    {
        return self::ofPayment(OrderingActivityType::PaymentReceiptUndone, $payment);
    }

    private static function ofPayment(OrderingActivityType $type, ReceivedPayment $payment): self
    {
        $order = $payment->getOrder();
        $submission = $order->getSubmission();

        return new self($type, $submission->getUuid(), $submission->getForm()->getTitle(), [
            'orderId' => $order->getId(),
            'paymentId' => $payment->getId(),
            'kind' => $payment->getKind()->value,
            'receivedOn' => $payment->getReceivedOn()->format('Y-m-d'),
            'amountMinor' => $payment->getAmountMinor(),
            'currency' => $order->getCurrency(),
            'reason' => $payment->getReason(),
        ]);
    }

    /**
     * @param array<string, array{old: string|int|bool|null, new: string|int|bool|null}> $changes by setting name
     */
    public static function shopSettingsModified(ShopSettings $settings, array $changes): self
    {
        return new self(OrderingActivityType::ShopSettingsModified, self::SHOP_SETTINGS_ID, $settings->business()->companyName() ?? '', [
            'changes' => $changes,
        ]);
    }

    /**
     * The entry is the old value when removed, the new one when added.
     */
    public static function taxRateAdded(?ShopSettings $settings, TaxRateEntry $entry): self
    {
        return self::shopSettingsModified($settings ?? new ShopSettings(), [
            self::TAX_RATE => [
                'old' => null,
                'new' => self::describe($entry),
            ],
        ]);
    }

    public static function taxRateRemoved(?ShopSettings $settings, TaxRateEntry $entry): self
    {
        return self::shopSettingsModified($settings ?? new ShopSettings(), [
            self::TAX_RATE => [
                'old' => self::describe($entry),
                'new' => null,
            ],
        ]);
    }

    /**
     * Such as `NL standard 9% from 2027-01-01`.
     */
    private static function describe(TaxRateEntry $entry): string
    {
        return \sprintf(
            '%s %s %s%% from %s',
            $entry->getCountry(),
            $entry->getCategory()->value,
            TaxRatePercentage::fromPpm($entry->getRatePpm()),
            $entry->getValidFrom()->format('Y-m-d'),
        );
    }
}
