<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Digest;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatableInterface;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestLogInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestNoteInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Each form's summary of the day is claimed once, so a retry never sends it twice. A run that finds nothing is logged
 * as well, so the next summary starts where this one would have ended.
 *
 * @internal
 */
final readonly class AdminDigestDelivery
{
    /**
     * @param iterable<AdminDigestNoteInterface> $notes
     */
    public function __construct(
        private AdminDigestLogInterface $log,
        private SubmissionRepositoryInterface $submissions,
        private AdminDigestMailerInterface $mailer,
        private ClockInterface $clock = new NativeClock(),
        #[AutowireIterator(AdminDigestNoteInterface::class)]
        private iterable $notes = [],
    ) {
    }

    /**
     * @return bool whether a summary was mailed
     */
    public function deliver(FormInterface $form): bool
    {
        if ($form->getMailSettings()->adminMail()->mode() !== AdminMailMode::DailyDigest) {
            return false;
        }

        $formUuid = $form->getUuid();
        $until = $this->clock->now();
        if (! $this->log->claim($formUuid, $until)) {
            return false;
        }

        try {
            $from = $this->log->lastSentAt($formUuid) ?? $until->modify('-1 day');
            $digest = AdminDigest::collect($form, $this->submissions->findCompletedBetween($formUuid, $from, $until), $from, $until);
            if (! $digest->isEmpty()) {
                $this->mailer->send($digest->withNotes($this->notesFor($form)));
            }
        } catch (\Throwable $exception) {
            $this->log->release($formUuid, $until);
            throw $exception;
        }

        $this->log->markSent($formUuid, $until);

        return ! $digest->isEmpty();
    }

    /**
     * @return list<TranslatableInterface>
     */
    private function notesFor(FormInterface $form): array
    {
        $notes = [];
        foreach ($this->notes as $source) {
            array_push($notes, ...$source->notesFor($form));
        }

        return $notes;
    }
}
