<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * @internal
 */
final readonly class DoorAnswer
{
    /**
     * @param Ticket|null $ticket null when the code is of no ticket here
     */
    public function __construct(
        public Admission $admission,
        public ?Ticket $ticket = null,
    ) {
    }
}
