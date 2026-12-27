<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Input;

/**
 * A value left out stays as it is.
 *
 * @internal
 */
final readonly class UpdateSubmissionInput
{
    public function __construct(
        public ?bool $handled = null,
        public ?string $internalNote = null,
    ) {
    }
}
