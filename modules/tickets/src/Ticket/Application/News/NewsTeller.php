<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\News;

use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\MoneyBack;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\ToldState;

/**
 * First the money, as the mail says how much comes back. Each happens once, however often it is tried.
 *
 * @internal
 */
final readonly class NewsTeller
{
    /**
     * How a refund names what it is for; the id of the receiver follows.
     */
    public const string REFUND = 'called-off-';

    public function __construct(
        private NewsRepositoryInterface $news,
        private TicketRepositoryInterface $tickets,
        private NewsMail $mail,
        private ?MoneyOfTicketsInterface $money = null,
    ) {
    }

    public function tell(string $newsId, string $submissionUuid): void
    {
        $receiver = $this->news->receiver($newsId, $submissionUuid);
        if ($receiver === null) {
            return;
        }
        if ($receiver->waitsForMoney()) {
            // Outside a transaction of ours, as a refund is stored before the payment provider hears of it.
            [$money, $amount] = $this->giveBack($receiver);
            $this->news->change($receiver, static fn (NewsReceiver $receiver) => $receiver->giveBack($money, $amount));
        }
        $this->news->change($receiver, function (NewsReceiver $receiver): void {
            if ($receiver->getTold() === ToldState::Waiting) {
                $receiver->tell($this->mail->send($receiver) ? ToldState::Told : ToldState::NoAddress);
            }
        });
    }

    /**
     * @return array{MoneyBack, int}
     */
    private function giveBack(NewsReceiver $receiver): array
    {
        $submission = $receiver->getSubmission();
        $tickets = array_values(array_filter($this->tickets->ofSubmission($submission->getUuid()), static fn (Ticket $ticket): bool => $ticket->getCalledOffBy() === $receiver->getNews()));

        return $this->money?->giveBack($submission, $tickets, self::REFUND . $receiver->getId()) ?? [MoneyBack::Nothing, 0];
    }
}
