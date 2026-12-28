<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Mail;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * How much money went back, in the mail that says so.
 *
 * @internal
 */
final readonly class RefundMailContext implements MailContextProviderInterface, MailPartsInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private RefundRepositoryInterface $refunds,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $order = $statusMail?->type === StatusMailType::PaymentRefunded ? $this->orders->findBySubmission($submission) : null;
        // The occurrence of this mail is the number of the refund.
        $refund = $order === null ? null : array_find($this->refunds->forOrder($order), static fn (RefundInterface $one): bool => (string) $one->getSequence() === $statusMail?->occurrence);

        return [
            'refundedAmount' => $refund?->getAmount(),
        ];
    }

    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Notice->value => '@YiggleHive/ordering/mail/_refunded',
        ];
    }
}
