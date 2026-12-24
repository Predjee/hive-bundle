<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Processing\Application\Queue\FailedMessage;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Submission\Application\Message\ProcessSubmission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The failed messages as the processing dashboard lists them: what it was about, never answers or addresses.
 *
 * @internal
 */
final readonly class FailedMessageRows
{
    public const int LIST_LIMIT = 100;

    private const string DOMAIN = 'admin';

    public function __construct(
        private MessageQueueInterface $queue,
        private SubmissionRepositoryInterface $submissions,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(string $locale): array
    {
        $messages = $this->queue->failedMessages(self::LIST_LIMIT) ?? [];
        $submissions = $this->submissionsByUuid(array_values(array_filter(array_map(
            static fn (FailedMessage $message): ?string => $message->submissionUuid,
            $messages,
        ))));

        return array_map(fn (FailedMessage $message): array => [
            'id' => $message->id,
            'failedAt' => $message->failure->failedAt?->format(\DATE_ATOM),
            'message' => $this->messageLabel($message, $locale),
            'form' => $message->submissionUuid !== null
                ? ($submissions[$message->submissionUuid]?->getForm()->getTitle() ?? $this->translator->trans('yiggle_hive.processing.submission_gone', [], self::DOMAIN, $locale))
                : null,
            'reference' => $message->submissionUuid !== null ? $submissions[$message->submissionUuid]?->getReference() : null,
            'error' => $message->failure->error,
            'errorClass' => $message->failure->errorClass,
            'retries' => $message->failure->retries,
        ], $messages);
    }

    private function messageLabel(FailedMessage $message, string $locale): string
    {
        return match ($message->messageClass) {
            ProcessSubmission::class => $this->translator->trans('yiggle_hive.processing.message.confirmation', [], self::DOMAIN, $locale),
            SendStatusMail::class => $this->translator->trans('yiggle_hive.processing.message.' . ($message->mailType ?? 'status_mail'), [], self::DOMAIN, $locale),
            default => $message->messageClass,
        };
    }

    /**
     * @param list<string> $uuids
     * @return array<string, SubmissionInterface|null> by uuid, null for a submission that no longer exists
     */
    private function submissionsByUuid(array $uuids): array
    {
        $submissions = [];
        foreach (array_unique($uuids) as $uuid) {
            $submissions[$uuid] = $this->submissions->findByUuid($uuid);
        }

        return $submissions;
    }
}
