<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\SubmissionNamesInterface;
use Yiggle\Hive\Submission\Application\SubmissionPlaceInterface;
use Yiggle\Hive\Ticket\Application\Offer\TimeTexts;
use Yiggle\Hive\Ticket\Domain\Model\News;
use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;

/**
 * What was told, and who still has to hear it.
 *
 * @internal
 */
final readonly class NewsView
{
    private const int MOST = 50;

    public function __construct(
        private NewsRepositoryInterface $news,
        private SubmissionNamesInterface $names,
        private SubmissionPlaceInterface $place,
        private TimeTexts $times,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function of(Occasion $occasion, string $locale): array
    {
        return array_map(fn (News $news): array => $this->one($news, $locale), $this->news->ofOccasion($occasion));
    }

    /**
     * @return array<string, mixed>
     */
    private function one(News $news, string $locale): array
    {
        return [
            'id' => $news->getId(),
            'subject' => $news->getSubject(),
            'text' => $news->getText(),
            'writtenAt' => $this->clock->write($news->getWrittenAt()),
            'for' => $news->getKind()?->getName() ?? ($news->getSlot() === null ? null : $this->times->full($news->getSlot(), $locale)),
            'callsOff' => $news->callsOff(),
            'givesBack' => $news->givesBack(),
            ...$this->news->counts($news),
            'toDo' => array_map(fn (NewsReceiver $receiver): array => [
                'path' => '#' . $this->place->of($receiver->getSubmission()->getForm(), $receiver->getSubmission()->getUuid()),
                'name' => $this->names->of($receiver->getSubmission()),
                'told' => $receiver->getTold()->value,
                'money' => $receiver->getMoney()?->value,
                'minor' => $receiver->getAmountMinor(),
            ], $this->news->toDo($news, self::MOST)),
        ];
    }
}
