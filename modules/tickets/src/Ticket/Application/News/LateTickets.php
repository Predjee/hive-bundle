<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\News;

use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Message\TellTicketHolders;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Somebody paid by bank, or was paying, while it was called off: they hear it too, and get their money back.
 *
 * @internal
 */
final readonly class LateTickets
{
    public function __construct(
        private NewsRepositoryInterface $news,
        private OccasionRepositoryInterface $occasions,
        private SiteClock $clock,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * @param list<Ticket> $made of one registration, and stored
     */
    public function tell(array $made): void
    {
        // It may be called off while this one was being made.
        foreach ($made as $ticket) {
            $read[$ticket->getOccasion()->getId()] = $ticket->getOccasion();
            $slot = $ticket->getSlot();
            $slot === null ? null : $read[$slot->getId()] = $slot;
        }
        array_map($this->occasions->readAgain(...), array_values($read ?? []));
        $told = [];
        foreach (array_filter($made, self::isOff(...)) as $ticket) {
            $news = $this->news->thatCalledOff($ticket);
            $this->news->include($ticket, $news, $this->clock->now());
            if ($news !== null) {
                $told[$news->getId()] = new TellTicketHolders($news->getId(), $ticket->getSubmission()?->getUuid());
            }
        }
        array_map($this->bus->dispatch(...), array_values($told));
    }

    /**
     * What it is for does not go on.
     */
    public static function isOff(Ticket $ticket): bool
    {
        return $ticket->getOccasion()->isCalledOff() || $ticket->getSlot()?->isCalledOff() === true;
    }
}
