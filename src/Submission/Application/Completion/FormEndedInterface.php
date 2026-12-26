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
}
