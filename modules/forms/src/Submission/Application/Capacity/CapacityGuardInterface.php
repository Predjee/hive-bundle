<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Capacity;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Lets one visitor at a time take the last place.
 *
 * @api
 * @use-only
 */
interface CapacityGuardInterface
{
    /**
     * @template T
     *
     * @param array<string, mixed> $answers
     * @param callable(): T        $operation
     *
     * @return T
     *
     * @throws CapacityExceeded
     */
    public function guard(FormInterface $form, array $answers, callable $operation, ?string $excludeSubmission = null): mixed;
}
