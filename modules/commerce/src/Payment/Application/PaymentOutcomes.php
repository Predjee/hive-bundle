<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Payment\Application\Mail\PaymentMailTypes;
use Yiggle\Hive\Payment\Application\Prepaid\HeldMoney;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;
use Yiggle\Hive\Submission\Application\Message\ProcessSubmission;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What follows for the submission once its payment is paid or its latest attempt ends without money.
 *
 * @internal
 */
final readonly class PaymentOutcomes
{
    public function __construct(
        private EventDispatcherInterface $events,
        private MessageBusInterface $bus,
        private PaymentMailTypes $mailTypes,
        private HeldMoney $money = new HeldMoney(),
        private ?SubmissionHoldsInterface $reservations = null,
    ) {
    }

    /**
     * What it held is the customer's.
     */
    public function keep(SubmissionInterface $submission): void
    {
        $this->money->settle($submission);
        $this->reservations?->confirm($submission);
    }

    /**
     * The customer may retry, so only the latest attempt gives back what the submission held.
     */
    public function giveBack(SubmissionInterface $submission): void
    {
        $this->money->release($submission);
        $this->reservations?->release($submission);
    }

    public function paid(SubmissionInterface $submission): void
    {
        $this->events->dispatch(new SubmissionCompletedEvent($submission->getForm(), $submission));
        $this->bus->dispatch(new ProcessSubmission($submission->getUuid()));
    }

    public function unpaid(SubmissionInterface $submission, PaymentStatus $oldStatus): void
    {
        $failed = StatusMailType::PaymentFailed;
        if (! $failed->appliesTo($oldStatus) && $this->mailTypes->appliesToSubmission($failed, $submission)
            && $submission->getForm()->getMailSettings()->getStatusMail($failed)->enabled) {
            $this->bus->dispatch(new SendStatusMail($submission->getUuid(), $failed->value));
        }
    }
}
