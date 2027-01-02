<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * A gate that opens by itself, at work at this door at once.
 *
 * @internal
 */
final readonly class AddMachine
{
    public function __construct(
        public string $gateId,
        public string $name,
    ) {
    }
}
