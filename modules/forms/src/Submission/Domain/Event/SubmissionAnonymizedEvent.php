<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Event;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The answers and files are gone and the record stays, such as a paid order. Dispatched synchronously before the flush.
 *
 * @api
 */
final readonly class SubmissionAnonymizedEvent
{
    public function __construct(
        public SubmissionInterface $submission,
    ) {
    }
}
