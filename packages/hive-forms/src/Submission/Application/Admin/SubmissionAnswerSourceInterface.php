<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * Without loading the submissions themselves.
 *
 * @internal
 */
interface SubmissionAnswerSourceInterface
{
    /**
     * Keyed by step uuid, then by field name.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function iterateAnswersByFormUuid(string $formUuid): iterable;

    /**
     * Only of those that were sent and not cancelled, the newest first; one that waits for its payment is not sent yet.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function iterateSentAnswers(string $formUuid, ?\DateTimeImmutable $from): iterable;
}
