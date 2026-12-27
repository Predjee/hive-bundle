<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailDocumentsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What other contexts and the editor's own files add to a submission mail.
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
        private ?MailDocumentsInterface $documents = null,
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

    /**
     * @param list<int> $mediaIds
     *
     * @return list<MailFile>
     */
    public function documents(array $mediaIds, FormInterface $form): array
    {
        return $mediaIds === [] ? [] : $this->documents?->files(array_values(array_unique($mediaIds)), $form->getSubmissionSettings()->getLocale()) ?? [];
    }
}
