<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What happened to a submission, oldest first, including what other contexts record, such as payments and mails.
 *
 * @internal
 */
final readonly class SubmissionTimeline
{
    private const string DOMAIN = 'admin';

    private const string OWN = 'yiggle_hive.submission.timeline.';

    /**
     * @param iterable<SubmissionTimelineInterface> $contributors
     */
    public function __construct(
        private TranslatorInterface $translator,
        #[AutowireIterator(SubmissionTimelineInterface::class)]
        private iterable $contributors = [],
    ) {
    }

    /**
     * @return list<array{label: string, at: string}>
     */
    public function of(SubmissionInterface $submission, string $locale): array
    {
        // The rank orders events of the same second in their natural sequence.
        $events = [[new TimelineEvent(self::OWN . 'created', $submission->getCreatedAt()), 0]];
        foreach ($this->contributors as $contributor) {
            foreach ($contributor->events($submission) as $event) {
                $events[] = [$event, self::rank($event)];
            }
        }
        if ($submission->getCompletedAt() !== null) {
            $events[] = [new TimelineEvent(self::OWN . 'completed', $submission->getCompletedAt()), 2];
        }
        if ($submission->getHandledAt() !== null) {
            $events[] = [new TimelineEvent(self::OWN . 'handled', $submission->getHandledAt()), 4];
        }
        usort($events, static fn (array $a, array $b): int => [$a[0]->at, $a[1]] <=> [$b[0]->at, $b[1]]);

        return array_map(fn (array $event): array => [
            'label' => $this->label($event[0]->label, $locale),
            'at' => $event[0]->at->format(\DATE_ATOM),
        ], $events);
    }

    /**
     * A mail goes out after what it is about.
     */
    private static function rank(TimelineEvent $event): int
    {
        return preg_match('/^yiggle_hive\.submission\.timeline\.mail(_unsent)?\./', $event->label) === 1 ? 3 : 1;
    }

    private function label(string $key, string $locale): string
    {
        $label = $this->translator->trans($key, [], self::DOMAIN, $locale);

        return $label === $key ? $this->translator->trans(self::OWN . 'mail.other', [], self::DOMAIN, $locale) : $label;
    }
}
