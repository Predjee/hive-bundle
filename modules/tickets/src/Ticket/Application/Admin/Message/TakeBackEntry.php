<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * The last scan was a mistake.
 *
 * @internal
 */
final readonly class TakeBackEntry
{
    public function __construct(
        public string $ticketId,
        public string $partId,
    ) {
    }
}
