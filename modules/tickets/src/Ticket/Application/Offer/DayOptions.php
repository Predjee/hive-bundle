<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The days that have times, so a season does not become one list of a thousand. The times in a later step follow.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class DayOptions implements OptionListsInterface
{
    public const string KEY = 'ticket_days';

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
                $lists[$occasion->getId()] = $this->translator->trans('yiggle_hive.tickets.list.days', [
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
        $slots = $occasion === null ? [] : $this->times->of($occasion);
        $left = $occasion === null ? [] : $this->places->ofTimes($occasion, $slots);
        $days = [];
        $free = [];
        foreach ($slots as $slot) {
            $day = $this->texts->dayOf($slot);
            $days[$day] ??= $slot;
            $free[$day] = ($free[$day] ?? false) || $left[$slot->getId()] !== 0;
        }

        return array_map(function (string $day, TimeSlot $slot) use ($request, $free): SourceOption {
            $option = new SourceOption($day, $this->texts->day($slot, $request->locale));

            return $free[$day] ? $option : $option->soldOut();
        }, array_keys($days), array_values($days));
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
