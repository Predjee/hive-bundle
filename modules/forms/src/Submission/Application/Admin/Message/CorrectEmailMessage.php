<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Message;

/**
 * @internal
 */
final readonly class CorrectEmailMessage
{
    public function __construct(
        public string $uuid,
        public string $email,
    ) {
    }
}
