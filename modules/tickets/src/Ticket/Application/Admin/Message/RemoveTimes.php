<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * Those nobody has a ticket for.
 *
 * @internal
 */
final readonly class RemoveTimes
{
    /**
     * @param list<string> $slotIds
     */
    public function __construct(
        public string $occasionId,
        public array $slotIds,
    ) {
    }
}
