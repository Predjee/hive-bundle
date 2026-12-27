<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Input;

/**
 * @internal
 */
final readonly class CancelSubmissionInput
{
    public function __construct(
        public bool $releasePlaces = false,
    ) {
    }
}
