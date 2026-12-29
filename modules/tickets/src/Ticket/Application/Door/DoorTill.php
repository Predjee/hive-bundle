<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Admin\Message\SellAtDoor;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;
use Yiggle\Hive\Ticket\Domain\Repository\DoorSaleRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Sells tickets at the entrance. The money goes in a cash box or through a machine of the organiser; here it is counted.
 *
 * @internal
 */
final readonly class DoorTill
{
    private const int MOST = 50;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private DoorSaleRepositoryInterface $sales,
        private TicketRepositoryInterface $tickets,
        private PlacesLeft $places,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return list<Ticket>
     */
    public function sell(SellAtDoor $wanted): array
    {
        $kind = $this->occasions->find($wanted->occasionId)?->kind($wanted->kindId) ?? throw new TicketNotFound();
        $slots = $this->slots($kind, $wanted->slotIds);
        $slot = array_find($slots, static fn (TimeSlot $slot): bool => $slot->getPart() === null);
        if (! $kind->isForSaleAt($this->clock->now()) || \count($slots) < \count($wanted->slotIds)) {
            throw OccasionNotChanged::because('not_for_sale', $kind->getName());
        }
        if ($wanted->quantity < 1 || $wanted->quantity > self::MOST) {
            throw OccasionNotChanged::because('quantity');
        }

        // In the order the site takes them, so neither waits for the other.
        $limited = [$kind, ...$slots];
        usort($limited, static fn (Kind|TimeSlot $one, Kind|TimeSlot $other): int => $one->getId() <=> $other->getId());

        return $this->whilePlacesLast($limited, $wanted->quantity, function () use ($kind, $slot, $slots, $wanted): array {
            $sale = new DoorSale($kind, $wanted->quantity, $wanted->paidWith, $this->clock->now(), $wanted->by, $slot);
            $this->sales->add($sale);
            $sold = array_map(static fn (int $place): Ticket => new PlannedTicket($kind->getOccasion(), [$kind], null, $kind->getName(), $slots)->soldAtTheDoor($sale, $place), range(1, $wanted->quantity));
            array_map($this->tickets->add(...), $sold);

            return $sold;
        });
    }

    /**
     * @param list<string> $ids
     *
     * @return list<TimeSlot> those that go on, one for the event and one for each part
     */
    private function slots(Kind $kind, array $ids): array
    {
        $slots = [];
        foreach ($ids as $id) {
            $slot = $this->occasions->slot($id);
            $part = $slot?->getPart();
            if ($slot !== null && ! $slot->isCalledOff() && $slot->getOccasion() === $kind->getOccasion() && ($part === null || $kind->accessTo($part) !== null)) {
                $slots[$part?->getId() ?? ''] = $slot;
            }
        }

        return array_values($slots);
    }

    public function takeBack(string $saleId): void
    {
        $now = $this->clock->now();
        ($this->sales->find($saleId) ?? throw new TicketNotFound())->takeBack($now);
        foreach ($this->tickets->ofSale($saleId) as $ticket) {
            $ticket->moveTo(TicketState::Cancelled, $now);
        }
    }

    /**
     * @template T
     *
     * @param list<Kind|TimeSlot> $records
     * @param \Closure(): T       $sell
     *
     * @return T
     */
    private function whilePlacesLast(array $records, int $quantity, \Closure $sell): mixed
    {
        $record = array_shift($records);
        if ($record === null) {
            return $sell();
        }

        return $this->occasions->exclusively($record, function () use ($record, $records, $quantity, $sell): mixed {
            $left = $this->places->now($record) ?? $quantity;
            if ($left < $quantity) {
                throw OccasionNotChanged::because($left === 0 ? 'sold_out' : 'too_few_left', (string) $left);
            }

            return $this->whilePlacesLast($records, $quantity, $sell);
        });
    }
}
