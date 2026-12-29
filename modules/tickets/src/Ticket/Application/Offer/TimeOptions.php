<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\FollowsAnswersInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Application\Places\TicketPlaces;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The times of an occasion as choices in any form: those of the day somebody chose in an earlier step, else all of them.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class TimeOptions implements OptionListsInterface, FollowsAnswersInterface
{
    public const string KEY = 'ticket_times';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private OpenTimes $times,
        private PlacesLeft $places,
        private TimeTexts $texts,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        $lists = [];
        foreach ($this->occasions->all() as $occasion) {
            if ($occasion->usesTimes()) {
                $lists[$occasion->getId()] = $this->translator->trans('yiggle_hive.tickets.list.times', [
                    '%event%' => $occasion->getTitle(),
                ], 'admin', $locale);
            }
        }

        return $lists;
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        $occasion = $this->occasions->find($list);
        if ($occasion === null) {
            return [];
        }
        $day = ChosenDay::in($request, $occasion);
        $slots = $this->times->of($occasion, $day);
        $left = $this->places->ofTimes($occasion, $slots);

        return array_map(function (TimeSlot $slot) use ($request, $day, $left): SourceOption {
            $label = $day === null ? $this->texts->full($slot, $request->locale) : $this->texts->time($slot, $request->locale);
            $option = new SourceOption($slot->getId(), $label, itemReference: TicketPlaces::reference($slot->getId())->value);

            return $left[$slot->getId()] === 0 ? $option->soldOut() : $option;
        }, $slots);
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
