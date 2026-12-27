<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Processing\Application\Queue\FailedMessage;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Processing\Application\Queue\MessageSubject;
use Yiggle\Hive\Processing\Application\Queue\MessageSubjectsInterface;

/**
 * The failed messages as the processing dashboard lists them: what it was about, never answers or addresses.
 *
 * @internal
 */
final readonly class FailedMessageRows
{
    private const int LIMIT = 100;

    /**
     * @param iterable<MessageSubjectsInterface> $subjects
     */
    public function __construct(
        private MessageQueueInterface $queue,
        private TranslatorInterface $translator,
        #[AutowireIterator(MessageSubjectsInterface::class)]
        private iterable $subjects = [],
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(string $locale): array
    {
        $messages = $this->queue->failedMessages(self::LIMIT) ?? [];
        $subjects = $this->subjectsOf($messages, $locale);
        $rows = [];
        foreach ($messages as $index => $message) {
            $rows[] = [
                'id' => $message->id,
                'failedAt' => $message->failure->failedAt?->format(\DATE_ATOM),
                'message' => $this->translator->trans($message->label, [], 'admin', $locale),
                'subject' => ($subjects[$index] ?? null)?->title,
                'reference' => ($subjects[$index] ?? null)?->reference,
                'error' => $message->failure->error,
                'errorClass' => $message->failure->errorClass,
                'retries' => $message->failure->retries,
            ];
        }

        return $rows;
    }

    /**
     * @param list<FailedMessage> $failed
     *
     * @return array<int, MessageSubject>
     */
    private function subjectsOf(array $failed, string $locale): array
    {
        $messages = array_map(static fn (FailedMessage $message): object => $message->message, $failed);
        $subjects = [];
        foreach ($this->subjects as $source) {
            $subjects += $source->subjects($messages, $locale);
        }

        return $subjects;
    }
}
