<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Domain\PaidWith;

/**
 * Tickets for who comes without.
 *
 * @internal
 */
final readonly class SellAtDoor
{
    /**
     * @param list<string> $slotIds one for the event, and one for each part with times of its own
     */
    public function __construct(
        public string $occasionId,
        public string $kindId,
        public array $slotIds,
        public int $quantity,
        public PaidWith $paidWith,
        public ?string $by,
    ) {
    }
}
