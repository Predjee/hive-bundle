<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Repository;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * So Application services do not depend on Doctrine.
 *
 * @api
 * @use-only
 */
interface SubmissionRepositoryInterface
{
    public function save(SubmissionInterface $submission): void;

    /**
     * The caller flushes; the uploaded files are deleted after that flush.
     */
    public function remove(SubmissionInterface $submission): void;

    public function findByUuid(string $uuid): ?SubmissionInterface;

    /**
     * In one query, for whoever is asked about many at once.
     *
     * @param list<string> $uuids
     *
     * @return array<string, SubmissionInterface> by uuid
     */
    public function findByUuids(array $uuids): array;

    /**
     * @return iterable<int, SubmissionInterface>
     */
    public function iterateByFormUuid(string $formUuid): iterable;

    /**
     * Submissions of the form completed in `[from, until)`, whatever their status is now.
     *
     * @return list<SubmissionInterface>
     */
    public function findCompletedBetween(string $formUuid, \DateTimeImmutable $from, \DateTimeImmutable $until): array;
}
