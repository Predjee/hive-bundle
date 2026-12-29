<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Repository\DoorSaleRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * What can be sold at the door now, and what was sold today.
 *
 * @internal
 */
final readonly class TillView
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private DoorSaleRepositoryInterface $sales,
        private PlacesLeft $places,
        private EventDay $day,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion): array
    {
        $now = $this->clock->now();
        $left = $this->places->ofKinds($occasion);
        $slots = $occasion->usesTimes() ? array_values(array_filter($this->occasions->slots($occasion, $now, $this->day->nextAfter($now)), static fn (TimeSlot $slot): bool => ! $slot->isCalledOff() && ! $slot->isClosed())) : [];
        $free = $this->places->ofTimes($occasion, $slots);

        return [
            'currency' => Currency::of($this->currency)->code,
            'kinds' => array_map(static fn (Kind $kind): array => [
                'id' => $kind->getId(),
                'name' => $kind->getName(),
                'priceMinor' => $kind->getPriceMinor(),
                'extra' => $kind->isExtra(),
                'parts' => array_map(static fn (Access $access): string => $access->getPart()->getId(), $kind->getAccess()),
                'left' => $left[$kind->getId()],
            ], array_values(array_filter($occasion->getKinds(), static fn (Kind $kind): bool => $kind->isForSaleAt($now)))),
            'times' => array_map(fn (TimeSlot $slot): array => [
                'id' => $slot->getId(),
                'from' => $this->clock->write($slot->getStartsAt()),
                'until' => $this->clock->write($slot->getEndsAt()),
                'part' => $slot->getPart()?->getId(),
                'partName' => $slot->getPart()?->getName(),
                'surchargeMinor' => $slot->getSurchargeMinor(),
                'left' => $free[$slot->getId()],
            ], $slots),
            'today' => $this->today($this->sales->ofOccasion($occasion, $this->day->nextAfter($now)->modify('-1 day'))),
        ];
    }

    /**
     * @param list<DoorSale> $sales
     *
     * @return array<string, array{tickets: int, minor: int}> by how they paid
     */
    private function today(array $sales): array
    {
        $today = [];
        foreach (PaidWith::cases() as $way) {
            $paid = array_filter($sales, static fn (DoorSale $sale): bool => $sale->getPaidWith() === $way && $sale->getTakenBackAt() === null);
            $today[$way->value] = [
                'tickets' => array_sum(array_map(static fn (DoorSale $sale): int => $sale->getQuantity(), $paid)),
                'minor' => array_sum(array_map(static fn (DoorSale $sale): int => $sale->getAmountMinor(), $paid)),
            ];
        }

        return $today;
    }
}
