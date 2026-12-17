<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
interface SubmissionAdminLinkInterface
{
    /**
     * An absolute address that opens the submission in the admin.
     */
    public function url(SubmissionInterface $submission): string;
}
