<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who sent a submission, as the inbox shows them.
 *
 * @api
 * @use-only
 */
interface SubmissionSenderInterface
{
    /**
     * Where the confirmation goes, else the first email address that was given.
     */
    public function emailOf(SubmissionInterface $submission): ?string;

    public function nameOf(SubmissionInterface $submission): ?string;
}
