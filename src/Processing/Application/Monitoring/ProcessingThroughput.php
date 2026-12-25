<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Notification\Application\Mail\MessageHandler\SendConfirmationMailsHandler;
use Yiggle\Hive\Notification\Application\Mail\Type\LifecycleMailTypeRegistry;
use Yiggle\Hive\Processing\Application\Query\ProcessingQueryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * How many registrations and mails went through in a period; paid and open only where forms take payments.
 *
 * @internal
 * @phpstan-type Throughput array{period: string, registrations: int, paid?: int, unpaid?: int, open?: int, mails: array<string, int>}
 */
final readonly class ProcessingThroughput
{
    public function __construct(
        private ProcessingQueryInterface $submissions,
        private LifecycleMailTypeRegistry $mailTypes,
        private FormPaymentProfileInterface $payments,
    ) {
    }

    /**
     * @return Throughput
     */
    public function since(string $period, \DateTimeImmutable $since): array
    {
        $statuses = $this->submissions->countsByStatusSince($since);
        $sent = $this->submissions->sentMailCountsSince($since);

        $mails = [
            SendConfirmationMailsHandler::TYPE => $sent[SendConfirmationMailsHandler::TYPE] ?? 0,
        ];
        foreach (array_keys($this->mailTypes->all()) as $key) {
            $mails[$key] = $sent[$key] ?? 0;
        }

        $throughput = [
            'period' => $period,
            'registrations' => array_sum($statuses),
            'cancelled' => $statuses[SubmissionStatus::Cancelled->value] ?? 0,
            'mails' => $mails,
        ];
        if (! $this->payments->offersPayments()) {
            return $throughput;
        }

        return $throughput + [
            'paid' => $statuses[SubmissionStatus::Completed->value] ?? 0,
            'open' => $statuses[SubmissionStatus::AwaitingPayment->value] ?? 0,
        ];
    }
}
