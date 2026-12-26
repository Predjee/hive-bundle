<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What other contexts add to a submission mail.
 *
 * @internal
 */
final readonly class MailContributions
{
    /**
     * @param iterable<MailContextProviderInterface>    $contextProviders
     * @param iterable<MailAttachmentProviderInterface> $attachmentProviders
     */
    public function __construct(
        #[AutowireIterator(MailContextProviderInterface::class)]
        private iterable $contextProviders = [],
        #[AutowireIterator(MailAttachmentProviderInterface::class)]
        private iterable $attachmentProviders = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $context = [];
        foreach ($this->contextProviders as $provider) {
            $context = [...$context, ...$provider->context($form, $submission, $statusMail)];
        }

        return $context;
    }

    /**
     * @return list<MailFile>
     */
    public function files(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $files = [];
        foreach ($this->attachmentProviders as $provider) {
            $files = [...$files, ...$provider->attachments($form, $submission, $statusMail)];
        }

        return $files;
    }
}
