<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Availability;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\Reservation;
use Yiggle\Hive\Submission\Domain\Model\SourcedOptionItems;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;

/**
 * Held when it is placed or its payment starts, confirmed when it is paid or free, released when the payment fails or
 * the order is refunded.
 *
 * @internal
 */
final readonly class SubmissionReservations implements SubmissionHoldsInterface
{
    /**
     * @param iterable<AvailabilityInterface> $availabilities
     * @param iterable<SubmissionItemsInterface> $submissionItems
     */
    public function __construct(
        private CapacityService $capacity,
        private ReservationRepositoryInterface $reservations,
        #[AutowireIterator(AvailabilityInterface::class)]
        private iterable $availabilities = [],
        private ClockInterface $clock = new NativeClock(),
        #[AutowireIterator(SubmissionItemsInterface::class)]
        private iterable $submissionItems = [],
    ) {
    }

    /**
     * One that needs no payment keeps them at once. Runs inside {@see CapacityService::guard()}, so the places are
     * counted under the form's lock.
     *
     * @param array<string, mixed> $answers
     * @throws CapacityExceeded
     */
    public function place(FormInterface $form, SubmissionInterface $submission, array $answers): void
    {
        $this->hold($form, $submission, $answers);
        if ($submission->getStatus() === SubmissionStatus::Completed) {
            $this->confirm($submission);
        }
    }

    /**
     * For the reservation period.
     *
     * @param array<string, mixed> $answers
     * @throws CapacityExceeded
     */
    #[\Override]
    public function hold(FormInterface $form, SubmissionInterface $submission, array $answers): void
    {
        $until = \DateTimeImmutable::createFromInterface($this->clock->now())
            ->modify(\sprintf('+%d minutes', $this->capacity->reservationMinutes()));
        foreach ($this->quantities($form, $submission, $answers) as $reference => $quantity) {
            $item = new ItemReference((string) $reference);
            try {
                $this->availabilityOf($item)?->reserve($item, $quantity, $submission->getUuid(), $until);
            } catch (ItemUnavailable) {
                throw new CapacityExceeded($item->equals(ItemReference::form($form->getUuid())) ? CapacityService::FULL : CapacityService::OPTION_FULL);
            }
        }
    }

    #[\Override]
    public function confirm(SubmissionInterface $submission): void
    {
        foreach ($this->availabilities as $availability) {
            $availability->confirm($submission->getUuid());
        }
    }

    #[\Override]
    public function release(SubmissionInterface $submission): void
    {
        foreach ($this->availabilities as $availability) {
            $availability->release($submission->getUuid());
        }
    }

    /**
     * Gives back these units where the availability keeps count of them. Where it does not, such as the places of a form, everything the submission holds
     * goes back at once: when nothing is left of it, or when it was one place.
     *
     * @param array<string, positive-int> $units by item reference
     * @param bool                        $isAll whether nothing is left of it now
     */
    #[\Override]
    public function releaseUnits(SubmissionInterface $submission, array $units, bool $isAll = false): void
    {
        $goesBack = $isAll || $this->heldPlaces($submission) <= 1;
        foreach ($this->availabilities as $availability) {
            if ($availability instanceof ReleasesUnitsInterface) {
                self::releaseFrom($availability, $submission, $units);
            } elseif ($goesBack) {
                $availability->release($submission->getUuid());
            }
        }
    }

    /**
     * @param array<string, positive-int> $units
     */
    private static function releaseFrom(ReleasesUnitsInterface $availability, SubmissionInterface $submission, array $units): void
    {
        foreach ($units as $reference => $quantity) {
            $item = new ItemReference((string) $reference);
            if ($availability->supports($item)) {
                $availability->releaseUnits($item, $quantity, $submission->getUuid());
            }
        }
    }

    #[\Override]
    public function itemsOfOptions(SubmissionInterface $submission): array
    {
        return SourcedOptionItems::of($submission->answeredForm())->byOption();
    }

    /**
     * The largest quantity of one of its items, so a registration with a place on the form and on an option counts
     * once.
     */
    #[\Override]
    public function heldPlaces(SubmissionInterface $submission): int
    {
        $now = \DateTimeImmutable::createFromInterface($this->clock->now());
        $places = 0;
        foreach ($this->reservations->forSubmission($submission->getUuid()) as $reservation) {
            if ($reservation->isActiveAt($now)) {
                $places = max($places, $reservation->getQuantity());
            }
        }

        return $places;
    }

    /**
     * It reserved items of another availability only, such as products of a shop, and no places of a form.
     */
    #[\Override]
    public function isOrderOfItems(SubmissionInterface $submission): bool
    {
        $reservations = $this->reservations->forSubmission($submission->getUuid());

        return $reservations !== [] && array_all($reservations, fn (Reservation $reservation): bool => ! $this->isPlace($reservation->getItem()));
    }

    /**
     * Its payment completed after its hold lapsed and the places were taken by then.
     */
    public function placesOverLimit(SubmissionInterface $submission): int
    {
        return array_sum(array_filter($this->overLimit($submission), static fn (string $item): bool => new ItemReference($item)->formUuid() !== null, \ARRAY_FILTER_USE_KEY));
    }

    /**
     * The same for items of another availability, such as products that were sold out by then.
     *
     * @return array<string, int> how many too many, by item reference
     */
    #[\Override]
    public function itemsOverLimit(SubmissionInterface $submission): array
    {
        return array_filter($this->overLimit($submission), static fn (string $item): bool => new ItemReference($item)->formUuid() === null, \ARRAY_FILTER_USE_KEY);
    }

    #[\Override]
    public function itemsAwaited(SubmissionInterface $submission): array
    {
        return $this->overLimit($submission, true);
    }

    /**
     * @return array<string, int> by item reference
     */
    private function overLimit(SubmissionInterface $submission, bool $awaited = false): array
    {
        $over = [];
        foreach ($this->reservations->forSubmission($submission->getUuid()) as $reservation) {
            if ($reservation->getOverLimit() > 0 && $reservation->isAwaited() === $awaited) {
                $over[$reservation->getItem()->value] = $reservation->getOverLimit();
            }
        }

        return $over;
    }

    /**
     * One per place its answers take, plus its other items.
     *
     * @param array<string, mixed> $answers
     * @return array<string, int>
     */
    private function quantities(FormInterface $form, SubmissionInterface $submission, array $answers): array
    {
        $quantities = [];
        foreach ($this->capacity->items($form, $answers) as $item) {
            $quantities[$item->value] = ($quantities[$item->value] ?? 0) + 1;
        }
        foreach ($this->submissionItems as $items) {
            foreach ($items->items($submission) as $reference => $quantity) {
                $quantities[$reference] = ($quantities[$reference] ?? 0) + $quantity;
            }
        }

        // Always in the same order, so two orders of the same items wait for each other instead of blocking each other.
        ksort($quantities);

        return $quantities;
    }

    private function isPlace(ItemReference $item): bool
    {
        return $item->formUuid() !== null || $this->availabilityOf($item) instanceof KeepsPlacesInterface;
    }

    private function availabilityOf(ItemReference $item): ?AvailabilityInterface
    {
        foreach ($this->availabilities as $availability) {
            if ($availability->supports($item)) {
                return $availability;
            }
        }

        return null;
    }
}
