<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Prepaid;

use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Payment\Application\PaymentProviderInterface;
use Yiggle\Hive\Payment\Application\ProviderCheckout;
use Yiggle\Hive\Payment\Application\ProviderPayment;
use Yiggle\Hive\Payment\Application\ProviderRefund;
use Yiggle\Hive\Payment\Application\RefundingPaymentProviderInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;

/**
 * The payment of an order of which nothing is left to pay online. It is paid at once, and otherwise goes the way of every payment, so the order, its
 * mails and its refunds are the same. No form can choose it.
 *
 * @internal
 */
final readonly class PrepaidProvider implements PaymentProviderInterface, RefundingPaymentProviderInterface
{
    public const string ALIAS = 'prepaid';

    public function __construct(
        private ReturnUrlServiceInterface $returnUrls,
    ) {
    }

    #[\Override]
    public function isEnabled(): bool
    {
        return false;
    }

    #[\Override]
    public function startPayment(SubmissionPaymentInterface $payment): ?ProviderCheckout
    {
        $submission = $payment->getSubmission();
        $returnUrl = $submission->getReturnUrl();

        return $payment->getAmountMinor() > 0 ? null : new ProviderCheckout(self::ALIAS . '_' . $payment->getId(), $returnUrl === null || $returnUrl === '' ? '/' : $this->returnUrls->buildSignedFinalUrl($returnUrl, $submission->getUuid(), $submission->getForm()->getUuid()));
    }

    #[\Override]
    public function fetchPayment(string $transactionId): ProviderPayment
    {
        return new ProviderPayment(PaymentStatus::Completed);
    }

    /**
     * Nothing was paid here, so there is nothing to send back; {@see GiveBackPrepaid} does.
     */
    #[\Override]
    public function refund(SubmissionPaymentInterface $payment, Money $amount, string $idempotencyKey): ProviderRefund
    {
        return new ProviderRefund(self::ALIAS, RefundStatus::Refunded);
    }

    #[\Override]
    public function fetchRefundStatus(SubmissionPaymentInterface $payment, string $refundReference): RefundStatus
    {
        return RefundStatus::Refunded;
    }
}
