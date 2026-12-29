<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Event;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * An editor corrected what somebody typed, dispatched synchronously after it is stored.
 *
 * @api
 */
final readonly class SubmissionAnswersCorrectedEvent
{
    public function __construct(
        public SubmissionInterface $submission,
    ) {
    }
}
