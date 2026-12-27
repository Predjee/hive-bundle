<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Notification\Application\Mail\Confirmation\ConfirmationResult;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Sends the confirmation of a submission once more.
 *
 * @api
 * @use-only
 */
interface ConfirmationResenderInterface
{
    public function resend(SubmissionInterface $submission): ConfirmationResult;
}
