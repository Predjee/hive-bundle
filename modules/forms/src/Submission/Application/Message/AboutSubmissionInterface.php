<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * Work on the queue for one submission, which an administrator then sees beside it.
 *
 * @api
 */
interface AboutSubmissionInterface extends QueuedMessageInterface
{
    public function submissionUuid(): string;
}
