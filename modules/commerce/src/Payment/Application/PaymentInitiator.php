<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Event\PaymentFailedEvent;
use Yiggle\Hive\Payment\Domain\Event\PaymentInitiatedEvent;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal Responsible for initiating payment flows. This class is an internal
 *           orchestration service and not part of the public API.
 */
final readonly class PaymentInitiator implements PaymentInitiatorInterface
{
    public function __construct(
        private PaymentProviderRegistryInterface $providers,
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private PaymentHold $hold,
        private PaymentStart $start,
        private PaymentReminders $reminders,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * A retry creates a new attempt, unless the customer goes on with one of a moment ago. On failure it is marked failed,
     * `PaymentFailedEvent` is dispatched and the error rethrown.
     *
     * @throws \RuntimeException when payment initiation fails.
     */
    public function startPayment(FormInterface $form, SubmissionInterface $submission): string
    {
        if ($submission->getStatus()->isFinal()) {
            throw new \RuntimeException('The submission is already completed or cancelled.');
        }
        $alias = $this->paymentSettings->settingsFor($form)->getPaymentProvider() ?: throw new \RuntimeException('The form has no payment provider configured.');

        $payment = null;
        try {
            // An unknown one is refused before anything is held.
            $this->providers->get($alias);
            $attempt = $this->hold->take($form, $submission, $alias);
            $payment = $attempt->payment;
            $isStartedHere = $this->start->start($attempt);
        } catch (\Throwable $exception) {
            $this->hold->release($submission, $payment, $exception);
            $this->eventDispatcher->dispatch(new PaymentFailedEvent($form, $submission, $exception, $payment));

            throw $exception;
        }

        $checkoutUrl = (string) $payment->getCheckoutUrl();
        if ($isStartedHere) {
            $this->eventDispatcher->dispatch(new PaymentInitiatedEvent($form, $submission, $checkoutUrl, $payment));
            $this->reminders->schedule($form, $submission);
        }

        return $checkoutUrl;
    }
}
