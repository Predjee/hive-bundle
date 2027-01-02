<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * Which gates open at a door.
 *
 * @internal
 */
final readonly class UseMachines
{
    /**
     * @param list<string> $machineIds
     */
    public function __construct(
        public string $gateId,
        public array $machineIds,
    ) {
    }
}
