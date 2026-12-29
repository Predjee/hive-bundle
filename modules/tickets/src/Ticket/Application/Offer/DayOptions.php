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
            if ($occasion->hasSharedTimes()) {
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
        foreach ($slots as $slot) {
            $days[$this->texts->dayOf($slot)][] = $slot;
        }

        return array_map(fn (string $day, array $ofDay): SourceOption => $this->option($day, $ofDay, $left, $request->locale), array_keys($days), array_values($days));
    }

    /**
     * @param non-empty-list<TimeSlot> $slots
     * @param array<string, int|null>  $left  by time
     */
    private function option(string $day, array $slots, array $left, string $locale): SourceOption
    {
        $option = new SourceOption($day, $this->texts->day($slots[0], $locale))
            ->onDay($day)
            ->startingAt($this->texts->least($slots));
        // With one price all day they know it now.
        $isOnePrice = \count(array_unique(array_map(static fn (TimeSlot $slot): int => $slot->getSurchargeMinor(), $slots))) === 1;
        $more = $isOnePrice ? $this->texts->surcharge($slots[0], $locale) : null;
        $option = $more === null ? $option : $option->withHint($more);

        return array_any($slots, static fn (TimeSlot $slot): bool => $left[$slot->getId()] !== 0) ? $option : $option->soldOut();
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
