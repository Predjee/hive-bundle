<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionGateInterface;
use Yiggle\Hive\Submission\Application\Completion\CompletionStartFailed;
use Yiggle\Hive\Submission\Application\Completion\CompletionStatus;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class PaymentCompletionGate implements CompletionGateInterface
{
    public function __construct(
        private PaymentInitiatorInterface $paymentInitiator,
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private PaymentStatusProcessor $statusProcessor,
        private PaymentMethodChoice $methods,
        private PaymentReminders $mails,
    ) {
    }

    public function holds(FormInterface $form, SubmissionInterface $submission): bool
    {
        return $this->paymentSettings->settingsFor($form)->getPaymentMode() === PaymentMode::Online
            && ($submission->getTotalAmountMinor() ?? 0) > 0
            && $this->methods->chosen($form, $submission->getData()) === OrderPaymentMethod::Online;
    }

    /**
     * When an editor filled in the form, the customer pays from a link in a mail; the payment starts there.
     */
    public function start(FormInterface $form, SubmissionInterface $submission): ?string
    {
        if (Submission::of($submission)->getEnteredBy() !== null) {
            $this->mails->ask($form, $submission);

            return null;
        }

        try {
            return $this->paymentInitiator->startPayment($form, $submission);
        } catch (\Throwable $e) {
            throw new CompletionStartFailed($submission->getUuid(), $e);
        }
    }

    public function status(SubmissionInterface $submission): CompletionStatus
    {
        return match ($this->statusProcessor->processBySubmissionUuid($submission->getUuid()) ?? PaymentStatus::Pending) {
            PaymentStatus::Open, PaymentStatus::Pending => CompletionStatus::Pending,
            PaymentStatus::Completed, PaymentStatus::ChargedBack => CompletionStatus::Completed,
            PaymentStatus::Cancelled => CompletionStatus::Cancelled,
            PaymentStatus::Failed => CompletionStatus::Failed,
            PaymentStatus::Expired => CompletionStatus::Expired,
            PaymentStatus::Refunded => CompletionStatus::Refunded,
        };
    }
}
