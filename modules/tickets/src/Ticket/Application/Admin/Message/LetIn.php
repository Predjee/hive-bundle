<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Door\ClaimedVisit;

/**
 * Somebody shows a ticket.
 *
 * @internal
 */
final readonly class LetIn
{
    /**
     * @param string $shown the code of the ticket, or its id when somebody was found by name
     */
    public function __construct(
        public string $occasionId,
        public string $partId,
        public string $shown,
        public ClaimedVisit $visit,
    ) {
    }
}
