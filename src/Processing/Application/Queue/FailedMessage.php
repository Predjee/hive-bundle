<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Queue;

/**
 * @internal
 */
final readonly class FailedMessage
{
    public function __construct(
        public string $id,
        public string $label,
        public ?string $submissionUuid,
        public MessageFailure $failure,
    ) {
    }
}
