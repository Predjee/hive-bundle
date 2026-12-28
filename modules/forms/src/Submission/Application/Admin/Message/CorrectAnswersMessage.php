<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Message;

/**
 * @internal
 */
final readonly class CorrectAnswersMessage
{
    /**
     * @param array<mixed> $answers what was entered, by the key of the answer
     */
    public function __construct(
        public string $uuid,
        public array $answers,
    ) {
    }
}
