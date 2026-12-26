<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Monitoring;

use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Notification\Application\Mail\MessageHandler\SendConfirmationMailsHandler;
use Yiggle\Hive\Notification\Application\Mail\Type\LifecycleMailTypeRegistry;
use Yiggle\Hive\Processing\Application\Monitoring\ThroughputInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * How many submissions and mails went through; paid and open only where forms take payments.
 *
 * @internal
 */
final readonly class DeliveryThroughput implements ThroughputInterface
{
    public function __construct(
        private DeliveryQueryInterface $deliveries,
        private LifecycleMailTypeRegistry $mailTypes,
        private FormPaymentProfileInterface $payments,
    ) {
    }

    #[\Override]
    public function since(\DateTimeImmutable $since): array
    {
        $statuses = $this->deliveries->countsByStatusSince($since);
        $sent = $this->deliveries->sentMailCountsSince($since);
        $rows = [
            'registrations' => array_sum($statuses),
        ];
        if ($this->payments->offersPayments()) {
            $rows['paid'] = $statuses[SubmissionStatus::Completed->value] ?? 0;
            $rows['open'] = $statuses[SubmissionStatus::AwaitingPayment->value] ?? 0;
        }
        $rows['cancelled'] = $statuses[SubmissionStatus::Cancelled->value] ?? 0;
        foreach ([SendConfirmationMailsHandler::TYPE, ...array_keys($this->mailTypes->all())] as $type) {
            $rows['mail.' . $type] = $sent[$type] ?? 0;
        }

        return $rows;
    }
}
