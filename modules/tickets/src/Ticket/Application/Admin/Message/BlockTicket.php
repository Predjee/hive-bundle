<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * Lets nobody in with it, or again.
 *
 * @internal
 */
final readonly class BlockTicket
{
    public function __construct(
        public string $ticketId,
        public bool $blocked,
    ) {
    }
}
