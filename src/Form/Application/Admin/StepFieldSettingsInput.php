<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

/**
 * How a field sits in its step, apart from its conditions.
 *
 * @internal
 */
final readonly class StepFieldSettingsInput
{
    public function __construct(
        public int $width = 100,
        public bool $required = false,
        public ?bool $includeInAdminMail = null,
        public ?bool $includeInCustomerMail = null,
    ) {
    }
}
