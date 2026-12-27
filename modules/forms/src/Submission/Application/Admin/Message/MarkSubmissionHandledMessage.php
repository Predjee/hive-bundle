<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Message;

/**
 * Leaves the note as it is.
 *
 * @internal
 */
final readonly class MarkSubmissionHandledMessage
{
    public function __construct(
        public string $uuid,
        public bool $handled,
    ) {
    }
}
