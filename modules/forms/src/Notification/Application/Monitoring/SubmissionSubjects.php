<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Monitoring;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Processing\Application\Queue\MessageSubject;
use Yiggle\Hive\Processing\Application\Queue\MessageSubjectsInterface;
use Yiggle\Hive\Submission\Application\Message\AboutSubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Names the form and the reference of a submission a message was about.
 *
 * @internal
 */
final readonly class SubmissionSubjects implements MessageSubjectsInterface
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function subjects(array $messages, string $locale): array
    {
        $subjects = [];
        foreach ($messages as $key => $message) {
            if (! $message instanceof AboutSubmissionInterface) {
                continue;
            }
            $submission = $this->submissions->findByUuid($message->submissionUuid());
            $subjects[$key] = $submission === null
                ? new MessageSubject($this->translator->trans('yiggle_hive.processing.submission_gone', [], 'admin', $locale))
                : new MessageSubject($submission->getForm()->getTitle(), $submission->getReference());
        }

        return $subjects;
    }
}
