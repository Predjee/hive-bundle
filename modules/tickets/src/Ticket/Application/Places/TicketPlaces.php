<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Places;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Availability\ItemUnavailable;
use Yiggle\Hive\Submission\Application\Availability\KeepsPlacesInterface;
use Yiggle\Hive\Submission\Application\Availability\ReleasesUnitsInterface;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;
use Yiggle\Hive\Submission\Domain\Model\ReservationState;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Keeps the places of kinds and times while somebody pays. Also of those without a limit, so one that gets a limit later knows how many there are.
 *
 * @internal
 */
final readonly class TicketPlaces implements KeepsPlacesInterface, ReleasesUnitsInterface
{
    public const string PREFIX = 'ticket:';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlacesLeft $left,
        private PlacesLock $lock,
        private ReservationRepositoryInterface $reservations,
        private SubmissionRepositoryInterface $submissions,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string $id of a kind or a time
     */
    public static function reference(string $id): ItemReference
    {
        return new ItemReference(self::PREFIX . $id);
    }

    #[\Override]
    public function supports(ItemReference $item): bool
    {
        return str_starts_with($item->value, self::PREFIX);
    }

    #[\Override]
    public function left(ItemReference $item): ?int
    {
        $record = $this->record($item);

        return $record === null ? 0 : $this->left->now($record);
    }

    #[\Override]
    public function reserve(ItemReference $item, int $quantity, string $submissionUuid, \DateTimeImmutable $until): void
    {
        $record = $this->record($item) ?? throw new ItemUnavailable($item, $quantity, 0);
        $this->lock->during([$record], function () use ($record, $item, $quantity, $submissionUuid, $until): void {
            $reservation = $this->reservations->find($submissionUuid, $item);
            if ($reservation?->getState() === ReservationState::Confirmed) {
                return;
            }
            $left = $this->left->now($record, $submissionUuid);
            if ($left !== null && $left < $quantity) {
                throw new ItemUnavailable($item, $quantity, $left);
            }
            $reservation?->hold($quantity, $until, $this->clock->now());
            $this->reservations->save($reservation ?? new Reservation(
                $this->submissions->findByUuid($submissionUuid) ?? throw new \InvalidArgumentException(\sprintf('Submission "%s" is not stored.', $submissionUuid)),
                $item,
                $quantity,
                $until,
                $this->clock->now(),
            ));
        });
    }

    /**
     * To another time.
     *
     * @throws ItemUnavailable
     */
    public function move(SubmissionInterface $submission, TimeSlot $from, TimeSlot $to, int $quantity): void
    {
        $this->lock->during([$from, $to], function () use ($submission, $from, $to, $quantity): void {
            $this->takeMore($submission, $from, $to, $quantity);
            $old = $this->reservations->find($submission->getUuid(), self::reference($from->getId()));
            $old?->releaseUnits($quantity, $this->clock->now());
            $this->reservations->save(...array_filter([$old]));
        });
    }

    /**
     * For a ticket that takes its place by itself, as those of the door do.
     */
    public function leftFor(TimeSlot $from, TimeSlot $to, int $quantity): ?int
    {
        return $this->lock->during([$from, $to], fn (): ?int => $this->left->now($to, without: [
            $from->getId() => $quantity,
        ]));
    }

    /**
     * On top of what the registration has there, and paid for already.
     *
     * @throws ItemUnavailable
     */
    private function takeMore(SubmissionInterface $submission, TimeSlot $from, TimeSlot $slot, int $quantity): void
    {
        $now = $this->clock->now();
        $item = self::reference($slot->getId());
        $left = $this->left->now($slot, without: [
            $from->getId() => $quantity,
        ]) ?? $quantity;
        if ($left < $quantity) {
            throw new ItemUnavailable($item, $quantity, $left);
        }
        $reservation = $this->reservations->find($submission->getUuid(), $item);
        $places = $quantity + ($reservation?->isActiveAt($now) === true ? $reservation->getQuantity() : 0);
        $until = $now->modify('+10 minutes');
        $reservation?->hold($places, $until, $now);
        $reservation ??= new Reservation($submission, $item, $places, $until, $now);
        $reservation->confirm();
        $this->reservations->save($reservation);
    }

    #[\Override]
    public function confirm(string $submissionUuid): void
    {
        $this->each($submissionUuid, function (Reservation $reservation, Kind|TimeSlot|null $record) use ($submissionUuid): void {
            $isLate = $record !== null && ! $reservation->isActiveAt($this->clock->now());
            $reservation->confirm($isLate ? $this->left->now($record, $submissionUuid) : null);
        });
    }

    #[\Override]
    public function release(string $submissionUuid): void
    {
        $this->each($submissionUuid, fn (Reservation $reservation) => $reservation->release($this->clock->now()));
    }

    #[\Override]
    public function releaseUnits(ItemReference $item, int $quantity, string $submissionUuid): void
    {
        $this->each($submissionUuid, function (Reservation $reservation) use ($item, $quantity): void {
            if ($reservation->getItem()->equals($item)) {
                $reservation->releaseUnits($quantity, $this->clock->now());
            }
        });
    }

    /**
     * What nobody has a good ticket for goes to somebody else.
     *
     * @param list<Ticket> $tickets that are good, of this registration
     */
    public function keepOnly(SubmissionInterface $submission, array $tickets): void
    {
        $needed = array_count_values(array_merge(...array_map(static fn (Ticket $ticket): array => array_map(static fn (Kind|TimeSlot $record): string => $record->getId(), [...$ticket->getSlots(), ...$ticket->getKinds()]), $tickets)));
        $this->each($submission->getUuid(), function (Reservation $reservation) use ($needed): void {
            $surplus = $reservation->getQuantity() - ($needed[substr($reservation->getItem()->value, \strlen(self::PREFIX))] ?? 0);
            $surplus > 0 ? $reservation->releaseUnits($surplus, $this->clock->now()) : null;
        });
    }

    /**
     * @param \Closure(Reservation, Kind|TimeSlot|null): mixed $change
     */
    private function each(string $submissionUuid, \Closure $change): void
    {
        foreach ($this->reservations->forSubmission($submissionUuid, self::PREFIX) as $reservation) {
            $record = $this->record($reservation->getItem());
            $keep = function () use ($reservation, $record, $change): void {
                $change($reservation, $record);
                $this->reservations->save($reservation);
            };
            $record === null ? $keep() : $this->lock->during([$record], $keep);
        }
    }

    private function record(ItemReference $item): Kind|TimeSlot|null
    {
        $id = substr($item->value, \strlen(self::PREFIX));

        return $this->occasions->kind($id) ?? $this->occasions->slot($id);
    }
}
