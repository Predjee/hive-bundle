<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Digest;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * The daily summary of one form: the submissions completed in `[from, until)` that are still completed, oldest first.
 *
 * @internal
 */
final readonly class AdminDigest
{
    /**
     * @param list<SubmissionInterface> $submissions
     */
    private function __construct(
        public FormInterface $form,
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public array $submissions,
    ) {
    }

    /**
     * @param iterable<SubmissionInterface> $candidates
     */
    public static function collect(FormInterface $form, iterable $candidates, \DateTimeImmutable $from, \DateTimeImmutable $until): self
    {
        $submissions = [];
        foreach ($candidates as $submission) {
            $completedAt = $submission->getCompletedAt();
            if (
                $submission->getStatus() === SubmissionStatus::Completed
                && $submission->getForm()->getUuid() === $form->getUuid()
                && $completedAt !== null && $completedAt >= $from && $completedAt < $until
            ) {
                $submissions[] = $submission;
            }
        }
        usort($submissions, static fn (SubmissionInterface $a, SubmissionInterface $b): int => $a->getCompletedAt() <=> $b->getCompletedAt());

        return new self($form, $from, $until, $submissions);
    }

    public function isEmpty(): bool
    {
        return $this->submissions === [];
    }

    public function count(): int
    {
        return \count($this->submissions);
    }
}
