<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The handler checks the age again, so a transport that ignores the delay cannot send a reminder early.
 *
 * @internal
 */
final readonly class PaymentReminders
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * Asks a customer who was not on the site to pay, and reminds them as usual.
     */
    public function ask(FormInterface $form, SubmissionInterface $submission): void
    {
        $this->bus->dispatch(new SendStatusMail($submission->getUuid(), StatusMailType::PaymentRequest->value));
        $this->schedule($form, $submission);
    }

    public function schedule(FormInterface $form, SubmissionInterface $submission): void
    {
        $reminder = $form->getMailSettings()->getStatusMail(StatusMailType::PaymentReminder);
        if (! $reminder->enabled) {
            return;
        }

        $this->bus->dispatch(
            new SendStatusMail($submission->getUuid(), StatusMailType::PaymentReminder->value),
            [new DelayStamp($reminder->afterHours * 3_600_000)],
        );
    }
}
