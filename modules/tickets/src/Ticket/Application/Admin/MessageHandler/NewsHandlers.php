<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Admin\Message\TellAgain;
use Yiggle\Hive\Ticket\Application\Admin\Message\WriteNews;
use Yiggle\Hive\Ticket\Application\Admin\NewsInput;
use Yiggle\Hive\Ticket\Application\Message\TellTicketHolders;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\News;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
final readonly class NewsHandlers
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private NewsRepositoryInterface $news,
        private SiteClock $clock,
        private MessageBusInterface $bus,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function write(WriteNews $message): News
    {
        $input = $message->input;
        $occasion = $this->occasions->find($message->occasionId) ?? throw new TicketNotFound();
        $kind = $input->kind === null ? null : $occasion->kind($input->kind) ?? throw new TicketNotFound();
        $slot = $input->time === null ? null : $this->occasions->slot($input->time) ?? throw new TicketNotFound();
        self::check($input, $occasion, $slot);
        $news = new News($occasion, mb_substr($input->subject, 0, Occasion::MAX_LENGTH), $input->text, $this->clock->now(), $kind, $slot);
        if ($input->callsOff) {
            $news->callOff($input->givesBack);
        }
        $this->news->add($news);
        $this->tell($news->getId());

        return $news;
    }

    private static function check(NewsInput $input, Occasion $occasion, ?TimeSlot $slot): void
    {
        $reason = match (true) {
            $input->subject === '' || $input->text === '' => 'news_empty',
            $slot !== null && $slot->getOccasion() !== $occasion => 'no_times',
            $input->callsOff && $input->kind !== null => 'news_kind_off',
            $input->callsOff && $slot?->getPart() !== null => 'news_part_off',
            $input->callsOff && ($occasion->isCalledOff() || $slot?->isCalledOff() === true) => 'news_off_already',
            default => null,
        };
        if ($reason !== null) {
            throw OccasionNotChanged::because($reason);
        }
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function again(TellAgain $message): News
    {
        $news = $this->news->find($message->newsId) ?? throw new TicketNotFound();
        $this->tell($news->getId());

        return $news;
    }

    /**
     * Once it is stored.
     */
    private function tell(string $newsId): void
    {
        $this->bus->dispatch(new TellTicketHolders($newsId), [new DispatchAfterCurrentBusStamp()]);
    }
}
