<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The button that follows the parcel, in the mail that says it was sent.
 *
 * @internal
 */
final readonly class FulfilmentMailContext implements MailContextProviderInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        return [
            'trackingUrl' => $statusMail?->type === FulfilmentMailType::Sent ? $this->fulfilments->ofSubmission($submission->getUuid())?->getTrackingUrl() : null,
        ];
    }

    #[\Override]
    public function variableNames(FormInterface $form): array
    {
        return [];
    }

    #[\Override]
    public function variables(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt): array
    {
        return [];
    }
}
