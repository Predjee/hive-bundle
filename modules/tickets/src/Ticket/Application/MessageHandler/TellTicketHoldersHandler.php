<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Ticket\Application\Message\TellTicketHolders;
use Yiggle\Hive\Ticket\Application\News\NewsTeller;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;

/**
 * One message per registration, so a mail that fails is tried again by itself.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class TellTicketHoldersHandler
{
    public function __construct(
        private NewsRepositoryInterface $news,
        private NewsTeller $teller,
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(TellTicketHolders $message): void
    {
        if ($message->submissionUuid !== null) {
            $this->teller->tell($message->newsId, $message->submissionUuid);

            return;
        }
        $news = $this->news->find($message->newsId);
        foreach ($news === null ? [] : $this->news->waiting($news) as $submission) {
            $this->bus->dispatch(new TellTicketHolders($message->newsId, $submission));
        }
    }
}
