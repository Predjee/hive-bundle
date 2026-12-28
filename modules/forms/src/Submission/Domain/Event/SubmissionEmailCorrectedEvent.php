<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Event;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * An editor corrected the address the confirmation goes to, dispatched synchronously after the answer changed.
 *
 * @api
 */
final readonly class SubmissionEmailCorrectedEvent
{
    public function __construct(
        public SubmissionInterface $submission,
        public string $previous,
        public string $email,
    ) {
    }
}
