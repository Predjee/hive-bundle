<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\FollowsAnswersInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Application\Places\TicketPlaces;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The kinds of tickets of an occasion as choices in any form, with their price at the time somebody chose and the places that are left.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class KindOptions implements OptionListsInterface, FollowsAnswersInterface
{
    public const string KEY = 'tickets';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlacesLeft $places,
        private KindTexts $texts,
        private SiteClock $clock,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        $lists = [];
        foreach ($this->occasions->all() as $occasion) {
            $lists[$occasion->getId()] = $this->translator->trans('yiggle_hive.tickets.list.kinds', [
                '%event%' => $occasion->getTitle(),
            ], 'admin', $locale);
        }

        return $lists;
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        $occasion = $this->occasions->find($list);
        $left = $occasion === null ? [] : $this->places->ofKinds($occasion);

        $chosen = ChosenAnswer::in($request, TimeOptions::KEY . ':' . $list);
        $slot = $chosen === null ? null : $this->occasions->slot($chosen);
        $slot = $slot?->getOccasion() === $occasion ? $slot : null;
        $now = $this->clock->now();
        $days = $this->days($occasion?->getKinds() ?? []);

        return array_map(function (Kind $kind) use ($left, $slot, $now, $days): SourceOption {
            $option = $this->option($kind, $slot, $days[$kind->getId()] ?? null)->withLeft($left[$kind->getId()]);
            if (! $kind->isOnSale() || ! $kind->isForSaleAt($now)) {
                return $option->notOffered();
            }

            return $left[$kind->getId()] === 0 ? $option->soldOut() : $option;
        }, $occasion?->getKinds() ?? []);
    }

    /**
     * The day of each, when they are not all the same: a concert of one evening does not say it with every ticket.
     *
     * @param list<Kind> $kinds
     *
     * @return array<string, string|null> by the id of the kind
     */
    private function days(array $kinds): array
    {
        $days = [];
        foreach ($kinds as $kind) {
            $days[$kind->getId()] = $this->texts->day($kind);
        }

        return \count(array_unique($days)) > 1 ? $days : [];
    }

    private function option(Kind $kind, ?TimeSlot $slot, ?string $day): SourceOption
    {
        $option = new SourceOption($kind->getId(), mb_strcut($kind->getName(), 0, SourceOption::MAX_LENGTH), $kind->priceAt($slot), itemReference: TicketPlaces::reference($kind->getId())->value)
            ->describedAs($this->texts->description($kind));
        $option = $day === null ? $option : $option->onDay($day);

        return $kind->isExtra() ? $option->onTop() : $option;
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
