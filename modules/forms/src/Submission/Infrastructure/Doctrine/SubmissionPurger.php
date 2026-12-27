<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Submission\Application\Retention\SubmissionRecordHoldInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Upload\Application\Storage\FileStorageInterface;

/**
 * Paid and held ones can be kept without answers and files.
 *
 * @internal
 */
final readonly class SubmissionPurger
{
    private const int BATCH = 100;

    public function __construct(
        private SubmissionRepository $submissions,
        private FormRepositoryInterface $forms,
        private FileStorageInterface $storage,
        private EntityManagerInterface $em,
        #[Autowire(param: 'yiggle_hive.retention.months')]
        private ?int $defaultMonths = null,
        /**
         * @var iterable<SubmissionRecordHoldInterface>
         */
        #[AutowireIterator(SubmissionRecordHoldInterface::class)]
        private iterable $holds = [],
    ) {
    }

    /**
     * Null follows the bundle default, 0 keeps them forever. Trashed forms too: their submissions stay until the trash
     * item is removed.
     *
     * @return array{deleted: int, anonymized: int}
     */
    public function purgeExpired(bool $anonymizePaid, bool $dryRun = false): array
    {
        $total = [
            'deleted' => 0,
            'anonymized' => 0,
        ];
        foreach ($this->forms->findAllIncludingTrashed() as $form) {
            $months = $form->getSubmissionSettings()->getRetentionMonths() ?? $this->defaultMonths;
            if ($months === null || $months < 1) {
                continue;
            }
            $result = $this->purgeBefore(new \DateTimeImmutable(\sprintf('-%d months', $months)), $form->getUuid(), $anonymizePaid, $dryRun);
            $total['deleted'] += $result['deleted'];
            $total['anonymized'] += $result['anonymized'];
        }

        return $total;
    }

    /**
     * @return array{deleted: int, anonymized: int}
     */
    public function purgeBefore(\DateTimeImmutable $before, ?string $formUuid, bool $anonymizePaid, bool $dryRun = false): array
    {
        $counts = [
            'deleted' => 0,
            'anonymized' => 0,
        ];
        foreach ($this->submissions->iterateCreatedBefore($before, $formUuid) as $submission) {
            $outcome = $this->purge($submission, $anonymizePaid, $dryRun);
            if ($outcome === null) {
                continue;
            }
            ++$counts[$outcome];
            if (! $dryRun && ($counts['deleted'] + $counts['anonymized']) % self::BATCH === 0) {
                $this->em->flush();
                $this->em->clear();
            }
        }

        if (! $dryRun) {
            $this->em->flush();
        }

        return $counts;
    }

    /**
     * @return 'deleted'|'anonymized'|null null for a kept record that holds no answers anymore
     */
    private function purge(SubmissionInterface $submission, bool $anonymizePaid, bool $dryRun): ?string
    {
        $paid = $submission->getStatus() === SubmissionStatus::Completed;
        if (($anonymizePaid && $paid) || $this->isHeld($submission)) {
            if ($submission->getData() === []) {
                return null;
            }
            if (! $dryRun) {
                $this->anonymize($submission);
            }

            return 'anonymized';
        }
        if (! $dryRun) {
            // The files go once the flush succeeded.
            $this->em->remove($submission);
        }

        return 'deleted';
    }

    /**
     * Deleted, or kept as a record without answers and files while a record hold applies, such as an invoice the law
     * requires to keep.
     *
     * @return bool true when deleted, false when kept as a record
     */
    public function erase(SubmissionInterface $submission): bool
    {
        if ($this->isHeld($submission)) {
            $this->anonymize($submission);

            return false;
        }
        $this->em->remove($submission);

        return true;
    }

    private function anonymize(SubmissionInterface $submission): void
    {
        $this->storage->deleteSubmissionFiles($submission->getUuid());
        $submission->anonymize();
    }

    private function isHeld(SubmissionInterface $submission): bool
    {
        foreach ($this->holds as $hold) {
            if ($hold->holds($submission)) {
                return true;
            }
        }

        return false;
    }
}
