<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * They come at another time.
 *
 * @internal
 */
final readonly class MoveTicket
{
    /**
     * @param bool $together with everybody of the same registration who comes at the same time
     */
    public function __construct(
        public string $ticketId,
        public string $slotId,
        public bool $together,
    ) {
    }
}
