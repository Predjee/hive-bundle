<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * @internal
 */
final readonly class NewMachine
{
    /**
     * @param string $key shown once
     */
    public function __construct(
        #[\SensitiveParameter]
        public string $key,
    ) {
    }
}
