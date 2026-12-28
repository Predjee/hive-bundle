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
    public const string PREFIX = 'shop:';

    public function __construct(
        private StockInterface $stock,
        private ReservationRepositoryInterface $reservations,
        private SubmissionRepositoryInterface $submissions,
        private ClockInterface $clock,
        private LaterDelivery $later,
        private UnitsLeft $units,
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
        return $this->later->daysOf(self::ownId($item)) !== null ? null : $this->units->of([self::ownId($item)])[self::ownId($item)] ?? null;
    }

    /**
     * @param list<string> $itemIds
     * @param string|null  $ownOrder the submission of an earlier order of the same visitor; what it holds is theirs
     *
     * @return array<string, int> by item, of those whose stock is counted
     */
    public function leftOf(array $itemIds, ?string $ownOrder = null): array
    {
        return $this->units->of($itemIds, $ownOrder);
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
     * A payment that arrives after its hold lapsed takes what others left; the rest is kept as over the limit. So is what is sold without having it, as awaited.
     */
    #[\Override]
    public function confirm(string $submissionUuid): void
    {
        $this->each($submissionUuid, function (Reservation $reservation, string $itemId, ?int $onHand) use ($submissionUuid): void {
            if ($reservation->getState() === ReservationState::Confirmed) {
                return;
            }
            $isLater = $this->later->daysOf($itemId) !== null;
            $available = $reservation->isWaitingAt($this->clock->now()) && ! $isLater ? $onHand : $this->leftFor($reservation->getItem(), $submissionUuid, $onHand);
            $reservation->confirm($available, $isLater);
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
        return $onHand === null ? null : $this->units->whileHeld(self::ownId($item), $submissionUuid, $onHand);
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
