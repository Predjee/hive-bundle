<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Completion;

/**
 * Whether a form shows this visitor how it ended instead of its steps; asking forgets nothing.
 *
 * @api
 *
 * @use-only
 */
interface FormEndedInterface
{
    public function hasEnded(string $formId): bool;

    /**
     * Makes way for a new submission when the last one is settled and the visitor never came to see it, such as who closed the tab after
     * paying. One that can still be paid stays.
     */
    public function leaveSettled(string $formId): void;
}
