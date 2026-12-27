<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Submission\Application\Availability\ItemUnavailable;
use Yiggle\Hive\Submission\Application\Availability\ReleasesUnitsInterface;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;
use Yiggle\Hive\Submission\Domain\Model\ReservationState;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Units of the catalogue's items for orders: held while a payment is open, taken from the stock when it is paid, put
 * back when they are released. Holds are the reservations every form uses, so the inbox, the refund dialog and
 * retention know them too. Everything runs under the item's stock lock.
 *
 * @internal
 */
final readonly class ShopAvailability implements ReleasesUnitsInterface
{
    private const string PREFIX = 'shop:';

    public function __construct(
        private StockInterface $stock,
        private ReservationRepositoryInterface $reservations,
        private SubmissionRepositoryInterface $submissions,
        private ClockInterface $clock,
        private LaterDelivery $later,
    ) {
    }

    public static function reference(string $itemId): ItemReference
    {
        return new ItemReference(self::PREFIX . $itemId);
    }

    /**
     * Null for a reference to something else.
     */
    public static function itemId(ItemReference $reference): ?string
    {
        return str_starts_with($reference->value, self::PREFIX) ? substr($reference->value, \strlen(self::PREFIX)) : null;
    }

    #[\Override]
    public function supports(ItemReference $item): bool
    {
        return str_starts_with($item->value, self::PREFIX);
    }

    #[\Override]
    public function left(ItemReference $item): ?int
    {
        $onHand = $this->stock->onHand(self::ownId($item));

        return $onHand === null || $this->later->daysOf(self::ownId($item)) !== null ? null : max(0, $onHand - ($this->reservations->waitingByItem($item->value, $this->clock->now())[$item->value] ?? 0));
    }

    /**
     * @param list<string> $itemIds
     * @param string|null  $ownOrder the submission of an earlier order of the same visitor; what it holds is theirs
     *
     * @return array<string, int> by item, of those whose stock is counted
     */
    public function leftOf(array $itemIds, ?string $ownOrder = null): array
    {
        $now = $this->clock->now();
        $onHand = $this->stock->onHandOf($itemIds);
        $waiting = $onHand === [] ? [] : $this->reservations->waitingByItem(self::PREFIX, $now);
        foreach ($waiting === [] || $ownOrder === null ? [] : $this->reservations->forSubmission($ownOrder, self::PREFIX) as $own) {
            $waiting[$own->getItem()->value] = ($waiting[$own->getItem()->value] ?? 0) - ($own->isWaitingAt($now) ? $own->getQuantity() : 0);
        }
        $left = [];
        foreach ($onHand as $itemId => $units) {
            $left[$itemId] = max(0, $units - ($waiting[self::PREFIX . $itemId] ?? 0));
        }

        return $left;
    }

    #[\Override]
    public function reserve(ItemReference $item, int $quantity, string $submissionUuid, \DateTimeImmutable $until): void
    {
        $this->stock->exclusively(self::ownId($item), function (?int $onHand) use ($item, $quantity, $submissionUuid, $until): void {
            $reservation = $this->locked($submissionUuid, $item);
            if ($reservation?->getState() === ReservationState::Confirmed) {
                return;
            }
            $left = $this->leftFor($item, $submissionUuid, $onHand);
            if ($left !== null && $left < $quantity && $this->later->daysOf(self::ownId($item)) === null) {
                throw new ItemUnavailable($item, $quantity, $left);
            }
            $reservation?->hold($quantity, $until, $this->clock->now());
            $this->reservations->save($reservation ?? new Reservation($this->submission($submissionUuid), $item, $quantity, $until, $this->clock->now()));
        });
    }

    /**
     * A payment that arrives after its hold lapsed takes what others left; the rest is kept as over the limit, like what is sold without having it.
     */
    #[\Override]
    public function confirm(string $submissionUuid): void
    {
        $this->each($submissionUuid, function (Reservation $reservation, string $itemId, ?int $onHand) use ($submissionUuid): void {
            if ($reservation->getState() === ReservationState::Confirmed) {
                return;
            }
            $available = $reservation->isWaitingAt($this->clock->now()) && $this->later->daysOf($itemId) === null ? $onHand : $this->leftFor($reservation->getItem(), $submissionUuid, $onHand);
            $reservation->confirm($available);
            $this->stock->take($itemId, $reservation->getQuantity() - $reservation->getOverLimit());
        });
    }

    #[\Override]
    public function release(string $submissionUuid): void
    {
        $this->each($submissionUuid, fn (Reservation $reservation, string $itemId) => $this->giveBack($reservation, $itemId, $reservation->getQuantity()));
    }

    /**
     * Only what waits for a payment, so an order that is paid at this very moment keeps its units.
     */
    public function releaseHold(string $submissionUuid): void
    {
        $this->each($submissionUuid, function (Reservation $reservation, string $itemId): void {
            if ($reservation->getState() === ReservationState::Held) {
                $this->giveBack($reservation, $itemId, $reservation->getQuantity());
            }
        });
    }

    #[\Override]
    public function releaseUnits(ItemReference $item, int $quantity, string $submissionUuid): void
    {
        $this->each($submissionUuid, fn (Reservation $reservation, string $itemId) => $this->giveBack($reservation, $itemId, $quantity), $item);
    }

    private function locked(string $submissionUuid, ItemReference $item): ?Reservation
    {
        $reservation = $this->reservations->find($submissionUuid, $item);
        if ($reservation !== null) {
            $this->reservations->lock($reservation);
        }

        return $reservation;
    }

    private function submission(string $uuid): SubmissionInterface
    {
        return $this->submissions->findByUuid($uuid) ?? throw new \InvalidArgumentException(\sprintf('Submission "%s" is not stored.', $uuid));
    }

    private function giveBack(Reservation $reservation, string $itemId, int $quantity): void
    {
        $taken = $reservation->releaseUnits($quantity, $this->clock->now());
        if ($taken > 0) {
            $this->stock->putBack($itemId, $taken);
        }
    }

    private function leftFor(ItemReference $item, string $submissionUuid, ?int $onHand): ?int
    {
        return $onHand === null ? null : max(0, $onHand - $this->reservations->waitingFor($item, $submissionUuid, $this->clock->now()));
    }

    /**
     * @param callable(Reservation, string, ?int): void $change
     */
    private function each(string $submissionUuid, callable $change, ?ItemReference $only = null): void
    {
        foreach ($this->reservations->forSubmission($submissionUuid, self::PREFIX) as $reservation) {
            if ($only !== null && ! $reservation->getItem()->equals($only)) {
                continue;
            }
            $itemId = self::ownId($reservation->getItem());
            $this->stock->exclusively($itemId, function (?int $onHand) use ($reservation, $itemId, $change): void {
                $this->reservations->lock($reservation);
                $change($reservation, $itemId, $onHand);
                $this->reservations->save($reservation);
            });
        }
    }

    private static function ownId(ItemReference $item): string
    {
        return self::itemId($item) ?? throw new \LogicException(\sprintf('"%s" is not an item of the shop.', $item->value));
    }
}
