<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\News;
use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\MoneyBack;
use Yiggle\Hive\Ticket\Domain\Reach;
use Yiggle\Hive\Ticket\Domain\ToldState;

/**
 * @phpstan-type NewsCounts array{told: array<value-of<ToldState>, int>, money: array<value-of<MoneyBack>, array{registrations: int, minor: int}>}
 *
 * @internal
 */
interface NewsRepositoryInterface
{
    public function find(string $id): ?News;

    /**
     * @return list<News> the last first
     */
    public function ofOccasion(Occasion $occasion): array;

    /**
     * Of tickets that let somebody in.
     */
    public function reach(Occasion $occasion, ?Kind $kind, ?TimeSlot $slot): Reach;

    /**
     * Stored right away, with everybody it is for. What it calls off opens no door from now on.
     */
    public function add(News $news): void;

    /**
     * What said that it does not go on, all of it or its time.
     */
    public function thatCalledOff(Ticket $ticket): ?News;

    /**
     * A ticket somebody got after that: it opens nothing, and the news is for them too.
     */
    public function include(Ticket $ticket, ?News $news, \DateTimeImmutable $now): void;

    /**
     * @return list<string> the uuids of registrations that did not hear it yet, or whose money did not go back
     */
    public function waiting(News $news): array;

    public function receiver(string $newsId, string $submissionUuid): ?NewsReceiver;

    public function receiverById(string $id): ?NewsReceiver;

    /**
     * One at a time per registration.
     *
     * @param \Closure(NewsReceiver): void $do
     */
    public function change(NewsReceiver $receiver, \Closure $do): void;

    /**
     * @return NewsCounts
     */
    public function counts(News $news): array;

    /**
     * Those somebody has to look at: without an address, or whose money does not go back by itself.
     *
     * @return list<NewsReceiver>
     */
    public function toDo(News $news, int $most): array;
}
