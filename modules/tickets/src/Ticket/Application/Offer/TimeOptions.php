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
use Yiggle\Hive\Ticket\Domain\Model\Part;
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
            foreach ($occasion->plannedFor() as $part) {
                $lists[($part ?? $occasion)->getId()] = $this->translator->trans('yiggle_hive.tickets.list.times', [
                    '%event%' => $part === null ? $occasion->getTitle() : $occasion->getTitle() . ', ' . $part->getName(),
                ], 'admin', $locale);
            }
        }

        return $lists;
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        $part = $this->occasions->part($list);
        $occasion = $part?->getOccasion() ?? $this->occasions->find($list);
        if ($occasion === null) {
            return [];
        }
        $day = $this->day($occasion, $part, $request);
        // Asked once, the tickets cost more. Asked of everybody by themselves, their time does.
        $costsMore = $request->form !== null && ! ChosenAnswer::isAskedOnce($request, self::KEY . ':' . $list);
        $slots = $this->times->of($occasion, $day, $part);
        $left = $this->places->ofTimes($occasion, $slots);
        $elsewhere = $this->elsewhere($part, $request);

        return array_map(function (TimeSlot $slot) use ($request, $day, $left, $costsMore, $elsewhere): SourceOption {
            $label = $day === null ? $this->texts->full($slot, $request->locale) : $this->texts->time($slot, $request->locale);
            $option = $this->option($slot, $label, $costsMore, $request->locale)->withLeft($left[$slot->getId()]);
            $option = $this->warned($option, $slot, $elsewhere, $request->locale);

            return $left[$slot->getId()] === 0 ? $option->soldOut() : $option;
        }, $slots);
    }

    /**
     * The day they chose, from a list of days or, for a part with times of its own, with the time of the event.
     */
    private function day(Occasion $occasion, ?Part $part, OptionRequest $request): ?string
    {
        $slot = $part === null ? null : $this->occasions->slot(ChosenAnswer::in($request, self::KEY . ':' . $occasion->getId()) ?? '');

        return $slot?->getOccasion() === $occasion ? $this->texts->dayOf($slot) : ChosenAnswer::in($request, DayOptions::KEY . ':' . $occasion->getId());
    }

    /**
     * @return list<TimeSlot> of other parts with times of their own, chosen in earlier steps
     */
    private function elsewhere(?Part $part, OptionRequest $request): array
    {
        // The event itself is around all of them.
        $others = array_filter($part?->getOccasion()->plannedFor() ?? [], static fn (?Part $other): bool => $other !== null && $other !== $part);

        return array_values(array_filter(array_map(fn (Part $other): ?TimeSlot => $this->occasions->slot(ChosenAnswer::in($request, self::KEY . ':' . $other->getId()) ?? ''), $others)));
    }

    /**
     * Nobody is in two places at once. It only says so: in a family one can swim while the other climbs.
     *
     * @param list<TimeSlot> $elsewhere
     */
    private function warned(SourceOption $option, TimeSlot $slot, array $elsewhere, string $locale): SourceOption
    {
        $other = array_find($elsewhere, $slot->overlaps(...));

        return $other === null ? $option : $option->withHint($this->translator->trans('yiggle_hive.tickets.same_time', [
            '%part%' => (string) $other->getPart()?->getName(),
            '%time%' => $this->texts->time($other, $locale),
        ], 'yiggle_hive', $locale));
    }

    /**
     * @param bool $costsMore the time has the surcharge, else it says what the tickets cost more
     */
    private function option(TimeSlot $slot, string $label, bool $costsMore, string $locale): SourceOption
    {
        $option = new SourceOption($slot->getId(), $label, $costsMore ? $slot->getSurchargeMinor() : 0, itemReference: TicketPlaces::reference($slot->getId())->value)
            ->onDay($this->texts->dayOf($slot), $this->texts->time($slot, $locale))
            ->startingAt($slot->getPart() === null ? $this->texts->least([$slot]) : null);
        $more = $costsMore ? null : $this->texts->surcharge($slot, $locale);

        return $more === null ? $option : $option->withHint($more);
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
