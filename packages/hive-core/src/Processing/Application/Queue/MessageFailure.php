<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Queue;

/**
 * Why and when a message last failed, and how often it was retried.
 *
 * @internal
 */
final readonly class MessageFailure
{
    public function __construct(
        public ?string $error = null,
        public ?string $errorClass = null,
        public ?\DateTimeImmutable $failedAt = null,
        public int $retries = 0,
    ) {
    }
}
