<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Withdrawal;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Shop\Domain\Event\OrderWithdrawnEvent;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionReference;

/**
 * Puts a sent withdrawal on the order it names, when it also names an email address of that order. The visitor hears
 * nothing about it, so nobody can find out which orders exist; without a match the editor sees it in the submissions.
 *
 * @internal
 */
final readonly class RecordWithdrawal
{
    public function __construct(
        private WithdrawalRepositoryInterface $withdrawals,
        private EventDispatcherInterface $events,
    ) {
    }

    #[AsEventListener]
    public function completed(SubmissionCompletedEvent $event): void
    {
        $submission = $event->submission;
        if ($event->form->getKind() !== WithdrawalFormKind::KEY || ! $submission instanceof Submission) {
            return;
        }
        $order = $this->orderIn($submission);
        if ($order !== null) {
            $this->withdrawals->record(new Withdrawal($submission, $order));
            $this->events->dispatch(new OrderWithdrawnEvent($order, $submission));
        }
    }

    /**
     * From any answer, so it does not matter how the editor names the fields.
     */
    private function orderIn(SubmissionInterface $submission): ?Order
    {
        $emails = self::emails($submission);
        foreach (array_unique(array_filter(array_map(SubmissionReference::normalize(...), self::answers($submission)))) as $reference) {
            $order = $this->withdrawals->orderWithReference($reference);
            if ($order !== null && array_intersect($emails, self::emails($order->getSubmission())) !== []) {
                return $order;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function emails(SubmissionInterface $submission): array
    {
        return array_values(array_filter(array_map(mb_strtolower(...), self::answers($submission)), static fn (string $answer): bool => filter_var($answer, \FILTER_VALIDATE_EMAIL) !== false));
    }

    /**
     * @return list<string>
     */
    private static function answers(SubmissionInterface $submission): array
    {
        $answers = array_merge(...array_values(array_map(static fn (mixed $step): array => \is_array($step) ? array_values($step) : [], $submission->getData())));

        return array_map(trim(...), array_values(array_filter($answers, is_string(...))));
    }
}
