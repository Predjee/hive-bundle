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

    /**
     * @param iterable<SubmissionDetailContributorInterface> $contributors
     */
    public function __construct(
        private TranslatorInterface $translator,
        #[AutowireIterator(SubmissionDetailContributorInterface::TAG)]
        private iterable $contributors = [],
    ) {
    }

    /**
     * @return list<array{label: string, at: string}>
     */
    public function of(SubmissionInterface $submission, string $locale): array
    {
        // [label key, moment, rank]; the rank orders events of the same second in their natural sequence.
        $events = [['created', $submission->getCreatedAt(), 0]];
        foreach ($this->contributors as $contributor) {
            foreach ($contributor->timeline($submission) as [$key, $at]) {
                $events[] = [$key, $at, str_starts_with($key, 'mail.') ? 3 : 1];
            }
        }
        if ($submission->getCompletedAt() !== null) {
            $events[] = ['completed', $submission->getCompletedAt(), 2];
        }
        if ($submission->getHandledAt() !== null) {
            $events[] = ['handled', $submission->getHandledAt(), 4];
        }
        usort($events, static fn (array $a, array $b): int => [$a[1], $a[2]] <=> [$b[1], $b[2]]);

        return array_map(fn (array $event): array => [
            'label' => $this->label('yiggle_hive.submission.timeline.' . $event[0], $locale),
            'at' => $event[1]->format(\DATE_ATOM),
        ], $events);
    }

    private function label(string $key, string $locale): string
    {
        $label = $this->translator->trans($key, [], self::DOMAIN, $locale);

        return $label === $key ? $this->translator->trans('yiggle_hive.submission.timeline.mail.other', [], self::DOMAIN, $locale) : $label;
    }
}
