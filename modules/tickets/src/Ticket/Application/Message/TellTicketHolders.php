<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * News for everybody with a ticket, or for one registration of them.
 *
 * @api
 */
final readonly class TellTicketHolders implements QueuedMessageInterface
{
    public function __construct(
        public string $newsId,
        public ?string $submissionUuid = null,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.ticket_news';
    }
}
