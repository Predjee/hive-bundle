<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * For those who registered before the form gave tickets, or before they were for something else.
 *
 * @api
 */
final readonly class MakeTicketsOfForm implements QueuedMessageInterface
{
    public function __construct(
        public string $formUuid,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.tickets';
    }
}
