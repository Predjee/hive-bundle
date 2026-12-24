<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Definition;

/**
 * How a field sits in its step: whether it must be answered, its width and which mails show it.
 *
 * @api
 */
final readonly class FieldPlacement
{
    public function __construct(
        public bool $required = false,
        public int $width = 100,
        public bool $includeInAdminMail = true,
        public bool $includeInCustomerMail = true,
    ) {
    }
}
