<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * A gate that is gone: it opens for nothing any more.
 *
 * @internal
 */
final readonly class RemoveMachine
{
    public function __construct(
        public string $machineId,
    ) {
    }
}
