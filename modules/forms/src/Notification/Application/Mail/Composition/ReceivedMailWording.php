<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailWordingInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Somebody has a place, paid for something, or sent a message: three mails that should not read the same.
 *
 * @internal
 */
#[AsTaggedItem(priority: -100)]
final readonly class ReceivedMailWording implements MailWordingInterface
{
    public function __construct(
        private SubmissionHoldsInterface $holds,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function wording(FormInterface $form, SubmissionInterface $submission): MailWording
    {
        $key = 'yiggle_hive.mail.received.' . match (true) {
            $submission->getStatus() === SubmissionStatus::AwaitingPayment => 'to_pay',
            $this->holds->heldPlaces($submission) > 0 => 'place',
            ($submission->getTotalAmountMinor() ?? 0) > 0 => 'order',
            default => 'message',
        };
        $about = [
            '%form%' => $form->getTitle(),
        ];

        return new MailWording($this->translator->trans($key . '.subject', $about, 'yiggle_hive'), $this->translator->trans($key . '.text', $about, 'yiggle_hive'));
    }
}
