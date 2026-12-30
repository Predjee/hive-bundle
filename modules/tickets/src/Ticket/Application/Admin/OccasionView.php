<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Application\Places\InUse;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * An event as its screen shows it.
 *
 * @internal
 */
final readonly class OccasionView
{
    private Currency $currency;

    public function __construct(
        private InUse $inUse,
        private PlacesLeft $places,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
        private ?TicketProductsInterface $products = null,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion): array
    {
        $inUse = $this->inUse->of($occasion);
        $taken = $this->places->taken($occasion);
        $skus = $this->products?->skus($occasion) ?? [];

        return [
            // An editor whose own clock says something else hears that.
            'clock' => $this->clock->write($this->clock->now()),
            'id' => $occasion->getId(),
            'title' => $occasion->getTitle(),
            'place' => $occasion->getPlace() ?? '',
            'calledOff' => $occasion->isCalledOff(),
            'daysAhead' => $occasion->getDaysAhead(),
            'changeHours' => $occasion->getChangeHours(),
            'currency' => $this->currency->code,
            'hasShop' => $this->products !== null,
            'hasTickets' => $inUse !== [],
            'parts' => array_map(fn (Part $part): array => $this->part($part, isset($inUse[$part->getId()])), $occasion->getParts()),
            'kinds' => array_map(fn (Kind $kind): array => [
                ...$this->kind($kind),
                'inUse' => isset($inUse[$kind->getId()]),
                'taken' => $taken[$kind->getId()] ?? 0,
                'skus' => $skus[$kind->getId()] ?? [],
            ], $occasion->getKinds()),
        ];
    }

    /**
     * @param list<TimeSlot> $slots
     *
     * @return list<array<string, mixed>>
     */
    public function times(Occasion $occasion, array $slots): array
    {
        $taken = $slots === [] ? [] : $this->places->taken($occasion);
        $left = $slots === [] ? [] : $this->places->ofTimes($occasion, $slots);

        return array_map(fn (TimeSlot $slot): array => [
            'id' => $slot->getId(),
            // As the clock of the site shows them, wherever the editor is.
            'from' => $this->clock->write($slot->getStartsAt()),
            'until' => $this->clock->write($slot->getEndsAt()),
            'places' => $slot->getPlaces(),
            'part' => $slot->getPart()?->getId(),
            'partName' => $slot->getPart()?->getName(),
            'closed' => $slot->isClosed(),
            'calledOff' => $slot->isCalledOff(),
            'surcharge' => (float) $this->currency->toDecimal($slot->getSurchargeMinor()),
            'taken' => $taken[$slot->getId()] ?? 0,
            'left' => $left[$slot->getId()],
        ], $slots);
    }

    /**
     * @return array<string, mixed>
     */
    private function part(Part $part, bool $inUse): array
    {
        return [
            'id' => $part->getId(),
            'name' => $part->getName(),
            'from' => $this->clock->write($part->getFrom()),
            'until' => $this->clock->write($part->getUntil()),
            'atChosenTime' => $part->isAtChosenTime(),
            'ownTimes' => $part->hasOwnTimes(),
            'minutesEarly' => $part->getMinutesEarly(),
            'goal' => $part->getGoal(),
            'leaving' => $part->getLeaving()->value,
            'inUse' => $inUse,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function kind(Kind $kind): array
    {
        return [
            'id' => $kind->getId(),
            'name' => $kind->getName(),
            'description' => $kind->getDescription() ?? '',
            'price' => (float) $this->currency->toDecimal($kind->getPriceMinor()),
            'places' => $kind->getPlaces(),
            'daysValid' => $kind->getDaysValid(),
            'extra' => $kind->isExtra(),
            'needsTicket' => $kind->needsTicket(),
            'onSale' => $kind->isOnSale(),
            'saleFrom' => $this->clock->write($kind->getSaleFrom()),
            'saleUntil' => $this->clock->write($kind->getSaleUntil()),
            'access' => array_map(static fn (Access $access): array => [
                'part' => $access->getPart()->getId(),
                'times' => $access->getTimes(),
                'per' => $access->getPer()->value,
            ], $kind->getAccess()),
        ];
    }
}
