<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\Message;

/**
 * @internal
 */
final readonly class CreateContactGroupMessage
{
    /**
     * @param array<string, mixed> $conditions
     */
    public function __construct(
        public string $name,
        public array $conditions,
    ) {
    }
}
