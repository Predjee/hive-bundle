<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Submission;

use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;

final class InMemoryReservations implements ReservationRepositoryInterface
{
    /**
     * @var list<Reservation>
     */
    public array $reservations = [];

    #[\Override]
    public function find(string $submissionUuid, ItemReference $item): ?Reservation
    {
        foreach ($this->reservations as $reservation) {
            if ($reservation->getSubmission()->getUuid() === $submissionUuid && $reservation->getItem()->equals($item)) {
                return $reservation;
            }
        }

        return null;
    }

    #[\Override]
    public function forSubmission(string $submissionUuid, string $itemPrefix = ''): array
    {
        return array_values(array_filter(
            $this->reservations,
            static fn (Reservation $reservation): bool => $reservation->getSubmission()->getUuid() === $submissionUuid
                && str_starts_with($reservation->getItem()->value, $itemPrefix),
        ));
    }

    #[\Override]
    public function save(Reservation ...$reservations): void
    {
        foreach ($reservations as $reservation) {
            if (! \in_array($reservation, $this->reservations, true)) {
                $this->reservations[] = $reservation;
            }
        }
    }

    #[\Override]
    public function waitingByItem(string $itemPrefix, \DateTimeImmutable $now): array
    {
        $waiting = [];
        foreach ($this->reservations as $reservation) {
            $item = $reservation->getItem()->value;
            if (str_starts_with($item, $itemPrefix) && $reservation->isWaitingAt($now)) {
                $waiting[$item] = ($waiting[$item] ?? 0) + $reservation->getQuantity();
            }
        }

        return $waiting;
    }

    #[\Override]
    public function lock(Reservation $reservation): void
    {
    }

    #[\Override]
    public function waitingFor(ItemReference $item, string $exceptSubmissionUuid, \DateTimeImmutable $now): int
    {
        return array_sum(array_map(static fn (Reservation $reservation): int => $reservation->getItem()->equals($item) && $reservation->isWaitingAt($now) && $reservation->getSubmission()->getUuid() !== $exceptSubmissionUuid ? $reservation->getQuantity() : 0, $this->reservations));
    }

    #[\Override]
    public function takenOf(ItemReference $item, string $exceptSubmissionUuid, \DateTimeImmutable $now): int
    {
        return array_sum(array_map(static fn (Reservation $reservation): int => $reservation->getItem()->equals($item) && $reservation->isActiveAt($now) && $reservation->getSubmission()->getUuid() !== $exceptSubmissionUuid ? $reservation->getQuantity() : 0, $this->reservations));
    }

    #[\Override]
    public function takenOfAll(array $items, \DateTimeImmutable $now): array
    {
        return array_intersect_key($this->takenByItem('', $now), array_flip(array_map(static fn (ItemReference $item): string => $item->value, $items)));
    }

    #[\Override]
    public function takenByItem(string $itemPrefix, \DateTimeImmutable $now): array
    {
        $taken = [];
        foreach ($this->reservations as $reservation) {
            $item = $reservation->getItem()->value;
            if (str_starts_with($item, $itemPrefix) && $reservation->isActiveAt($now)) {
                $taken[$item] = ($taken[$item] ?? 0) + $reservation->getQuantity();
            }
        }

        return $taken;
    }

    #[\Override]
    public function overLimitBySubmission(array $submissionUuids): array
    {
        $overLimit = [];
        foreach ($this->reservations as $reservation) {
            $uuid = $reservation->getSubmission()->getUuid();
            if ($reservation->getOverLimit() > 0 && ! $reservation->isAwaited() && \in_array($uuid, $submissionUuids, true)) {
                $overLimit[$uuid] = max($overLimit[$uuid] ?? 0, $reservation->getOverLimit());
            }
        }

        return $overLimit;
    }
}
