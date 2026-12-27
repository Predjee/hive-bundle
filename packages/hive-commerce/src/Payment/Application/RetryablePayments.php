<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Payment\Application\Mail\PaymentMailTypes;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A customer may pay again from the link in a request, reminder or failure mail, as long as such a mail applies.
 *
 * @internal
 */
final readonly class RetryablePayments
{
    public function __construct(
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private PaymentMailTypes $mailTypes,
    ) {
    }

    public function allows(SubmissionInterface $submission): bool
    {
        return $this->paymentSettings->settingsFor($submission->getForm())->getPaymentProvider() !== null
            && ($this->mailTypes->appliesToSubmission(StatusMailType::PaymentFailed, $submission)
                || $this->mailTypes->appliesToSubmission(StatusMailType::PaymentReminder, $submission)
                || $this->mailTypes->appliesToSubmission(StatusMailType::PaymentRequest, $submission));
    }
}
