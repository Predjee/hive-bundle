<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Event\PaymentFailedEvent;
use Yiggle\Hive\Payment\Domain\Event\PaymentInitiatedEvent;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal Responsible for initiating payment flows. This class is an internal
 *           orchestration service and not part of the public API.
 */
final readonly class PaymentInitiator implements PaymentInitiatorInterface
{
    public function __construct(
        private PaymentProviderRegistryInterface $providers,
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private SubmissionRepositoryInterface $submissions,
        private PaymentHold $hold,
        private PaymentReminders $reminders,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * Every call, also a retry, creates a new attempt. On failure it is marked failed, `PaymentFailedEvent` is
     * dispatched and the error rethrown.
     *
     * @throws \RuntimeException when payment initiation fails.
     */
    public function startPayment(FormInterface $form, SubmissionInterface $submission): string
    {
        $alias = $this->paymentSettings->settingsFor($form)->getPaymentProvider();
        if (! $alias) {
            throw new \RuntimeException('The form has no payment provider configured.');
        }
        if ($submission->getStatus()->isFinal()) {
            throw new \RuntimeException('The submission is already completed or cancelled.');
        }

        $payment = null;
        try {
            // An unknown one is refused before anything is held.
            $this->providers->get($alias);
            $payment = $this->hold->take($form, $submission, $alias);
            $checkout = $this->providers->get($payment->getProvider())->startPayment($payment) ?? throw new \RuntimeException(sprintf('Payment provider "%s" did not start the payment.', $alias));
            $payment->recordCheckout($checkout->reference);
        } catch (\Throwable $exception) {
            $this->hold->release($submission, $payment, $exception);
            $this->eventDispatcher->dispatch(new PaymentFailedEvent($form, $submission, $exception, $payment));

            throw $exception;
        }

        $this->submissions->save($submission);
        $this->eventDispatcher->dispatch(new PaymentInitiatedEvent($form, $submission, $checkout->checkoutUrl, $payment));
        $this->reminders->schedule($form, $submission);

        return $checkout->checkoutUrl;
    }
}
