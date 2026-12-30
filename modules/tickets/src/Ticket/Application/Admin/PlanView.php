<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\Model\TimeRuleHours;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The planning as its screen shows it.
 *
 * @internal
 */
final readonly class PlanView
{
    private Currency $currency;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlacesLeft $places,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion, ?Part $part): array
    {
        return [
            'title' => $occasion->getTitle(),
            'currency' => $this->currency->code,
            'targets' => array_map(static fn (?Part $one): array => [
                'part' => $one?->getId(),
                'name' => $one?->getName(),
            ], $occasion->plannedFor()),
            'today' => $this->clock->today()->format('Y-m-d'),
            'rules' => array_map($this->rule(...), $this->occasions->rules($occasion, $part)),
            'crowd' => [
                'most' => ($part ?? $occasion)->getMostInside(),
                'stay' => ($part ?? $occasion)->getStayMinutes(),
            ],
            'outside' => $this->outside($occasion, $part),
        ];
    }

    /**
     * Times people have a ticket for that are not in the planning any more.
     *
     * @return list<array{id: string, from: string|null, until: string|null, taken: int}>
     */
    private function outside(Occasion $occasion, ?Part $part): array
    {
        $closed = array_filter($this->occasions->slotsFor($occasion, $part, $this->clock->now()), static fn (TimeSlot $slot): bool => $slot->isClosed() && ! $slot->isByHand() && ! $slot->isCalledOff());
        $taken = $closed === [] ? [] : $this->places->taken($occasion);

        return array_values(array_filter(array_map(fn (TimeSlot $slot): array => [
            'id' => $slot->getId(),
            'from' => $this->clock->write($slot->getStartsAt()),
            'until' => $this->clock->write($slot->getEndsAt()),
            'taken' => $taken[$slot->getId()] ?? 0,
        ], $closed), static fn (array $slot): bool => $slot['taken'] > 0));
    }

    /**
     * @return array<string, mixed>
     */
    private function rule(TimeRule $rule): array
    {
        return [
            'id' => $rule->getId(),
            'name' => $rule->getName(),
            'usual' => $rule->isUsual(),
            'from' => $rule->getFirstDay(),
            'until' => $rule->getLastDay(),
            'hours' => array_map(fn (TimeRuleHours $hours): array => [
                'weekday' => $hours->getWeekday(),
                'starts' => $hours->getStarts(),
                'ends' => $hours->getEnds(),
                'minutes' => $hours->getMinutes(),
                'places' => $hours->getPlaces(),
                'surcharge' => (float) $this->currency->toDecimal($hours->getSurchargeMinor()),
            ], $rule->getHours()),
        ];
    }
}
