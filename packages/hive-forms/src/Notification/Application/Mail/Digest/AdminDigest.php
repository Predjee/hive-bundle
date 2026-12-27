<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Digest;

use Symfony\Contracts\Translation\TranslatableInterface;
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
     * @param list<TranslatableInterface> $notes
     */
    private function __construct(
        public FormInterface $form,
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public array $submissions,
        public array $notes = [],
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

    /**
     * @param list<TranslatableInterface> $notes
     */
    public function withNotes(array $notes): self
    {
        return new self($this->form, $this->from, $this->until, $this->submissions, $notes);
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
