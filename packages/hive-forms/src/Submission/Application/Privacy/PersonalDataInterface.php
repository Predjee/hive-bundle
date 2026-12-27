<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Privacy;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What is kept about somebody in their submissions, for a request to see or erase it.
 *
 * @api
 *
 * @use-only
 */
interface PersonalDataInterface
{
    /**
     * @param list<SubmissionInterface> $submissions
     *
     * @return list<array<string, mixed>> with what other contexts store beside them
     */
    public function export(array $submissions): array;

    /**
     * With their uploads.
     *
     * @param list<SubmissionInterface> $submissions
     *
     * @return int how many stay as a record without answers, as the law requires to keep their invoice
     */
    public function erase(array $submissions): int;
}
