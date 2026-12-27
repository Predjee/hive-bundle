<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Capacity;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Domain\Model\FormCapacities;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Model\SourcedOptionItems;

/**
 * A place is a registration or a row of a repeatable group, as {@see FormCapacities} decides. Completed submissions
 * hold their places; an open payment holds them for the reservation period.
 *
 * @internal
 */
final readonly class CapacityService implements CapacityGuardInterface
{
    public const string NOT_OPEN = 'not_open';

    public const string CLOSED = 'closed';

    public const string FULL = 'full';

    public const string OPTION_FULL = 'option_full';

    public function __construct(
        private CapacityCounterInterface $counter,
        #[Autowire(param: 'yiggle_hive.capacity.reservation_minutes')]
        private int $reservationMinutes = 30,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    public function hasLimits(FormInterface $form): bool
    {
        $availability = $form->getAvailabilitySettings();

        return $availability->getOpenFrom() !== null || $availability->getOpenUntil() !== null || $this->limitsPlaces($form);
    }

    public function limitsPlaces(FormInterface $form): bool
    {
        $capacities = FormCapacities::of($form);

        return $form->getAvailabilitySettings()->getMaxRegistrations() !== null || $capacities->hasOptionPlaces() || SourcedOptionItems::of($form)->exist();
    }

    /**
     * Null when it can be filled in.
     */
    public function unavailability(FormInterface $form, ?string $excludeSubmission = null): ?string
    {
        return $this->closedNow($form) ?? ($this->formPlacesLeft($form, FormCapacities::of($form), $excludeSubmission) === 0 ? self::FULL : null);
    }

    /**
     * @return array{taken: int, max: int|null}
     */
    public function places(FormInterface $form): array
    {
        return [
            'taken' => $this->placesTaken($form, FormCapacities::of($form)),
            'max' => $form->getAvailabilitySettings()->getMaxRegistrations(),
        ];
    }

    /**
     * Per step and field.
     *
     * @return array<string, array<string, list<string>>>
     */
    public function fullOptions(FormInterface $form, ?string $excludeSubmission = null): array
    {
        $capacities = FormCapacities::of($form);
        if (! $capacities->hasOptionPlaces()) {
            return [];
        }

        $taken = $this->taken($form, $capacities, $excludeSubmission);
        $full = [];
        foreach ($capacities->optionItems() as [$stepUuid, $name, $value]) {
            if (($taken[$stepUuid][$name][$value] ?? 0) >= $capacities->placesOf($stepUuid, $name, $value)) {
                $full[$stepUuid][$name][] = $value;
            }
        }

        return $full;
    }

    /**
     * Against other submissions only.
     *
     * @param array<string, mixed> $answers
     * @throws CapacityExceeded
     */
    public function assertAvailable(FormInterface $form, array $answers, ?string $excludeSubmission = null): void
    {
        $closed = $this->closedNow($form);
        if ($closed !== null) {
            throw new CapacityExceeded($closed);
        }
        $capacities = FormCapacities::of($form);
        $left = $this->formPlacesLeft($form, $capacities, $excludeSubmission);
        if ($left !== null && ($left === 0 || $capacities->places($answers) > $left)) {
            throw new CapacityExceeded(self::FULL);
        }
        if (! $capacities->hasOptionPlaces()) {
            return;
        }
        $fullStep = $capacities->overbookedStep($this->taken($form, $capacities, $excludeSubmission), $answers);
        if ($fullStep !== null) {
            throw new CapacityExceeded(self::OPTION_FULL, $fullStep);
        }
    }

    /**
     * Once per place: the form when it has a maximum, every chosen option with places, and every chosen option from a
     * source that names an item.
     *
     * @param array<string, mixed> $answers
     * @return list<ItemReference>
     */
    public function items(FormInterface $form, array $answers): array
    {
        $capacities = FormCapacities::of($form);
        $items = [];
        if ($form->getAvailabilitySettings()->getMaxRegistrations() !== null) {
            $items = array_fill(0, $capacities->places($answers), ItemReference::form($form->getUuid()));
        }

        foreach ($capacities->count([$answers]) as $stepUuid => $fields) {
            foreach ($fields as $name => $values) {
                foreach ($values as $value => $count) {
                    $items = [...$items, ...array_fill(0, $count, ItemReference::option($form->getUuid(), $stepUuid, $name, (string) $value))];
                }
            }
        }

        return [...$items, ...SourcedOptionItems::of($form)->chosen($answers)];
    }

    /**
     * Null when it has no limit.
     */
    public function left(FormInterface $form, ItemReference $item, ?string $excludeSubmission = null): ?int
    {
        $capacities = FormCapacities::of($form);
        if ($item->equals(ItemReference::form($form->getUuid()))) {
            return $this->formPlacesLeft($form, $capacities, $excludeSubmission);
        }

        foreach ($capacities->optionItems() as [$stepUuid, $name, $value, $reference]) {
            if ($reference->equals($item)) {
                $taken = $this->taken($form, $capacities, $excludeSubmission);

                return max(0, $capacities->placesOf($stepUuid, $name, $value) - ($taken[$stepUuid][$name][$value] ?? 0));
            }
        }

        return null;
    }

    /**
     * Keyed by item reference: paid, free and held for a payment.
     *
     * @return array<string, array{item: ItemReference, capacity: int, taken: int}>
     */
    public function optionPlaces(FormInterface $form): array
    {
        $capacities = FormCapacities::of($form);
        if (! $capacities->hasOptionPlaces()) {
            return [];
        }

        $taken = $this->taken($form, $capacities);
        $places = [];
        foreach ($capacities->optionItems() as [$stepUuid, $name, $value, $reference]) {
            $places[$reference->value] = [
                'item' => $reference,
                'capacity' => $capacities->placesOf($stepUuid, $name, $value),
                'taken' => $taken[$stepUuid][$name][$value] ?? 0,
            ];
        }

        return $places;
    }

    public function reservationMinutes(): int
    {
        return $this->reservationMinutes;
    }

    /**
     * So two visitors can never both take the last place.
     *
     * @template T
     * @param array<string, mixed> $answers
     * @param callable(): T $operation
     * @return T
     * @throws CapacityExceeded
     */
    #[\Override]
    public function guard(FormInterface $form, array $answers, callable $operation, ?string $excludeSubmission = null): mixed
    {
        if (! $this->hasLimits($form)) {
            // An order can still hold stock kept elsewhere; when one item is refused, nothing may stay behind.
            return $this->counter->together($operation);
        }

        return $this->counter->exclusively($form, function () use ($form, $answers, $operation, $excludeSubmission): mixed {
            $this->assertAvailable($form, $answers, $excludeSubmission);

            return $operation();
        });
    }

    /**
     * Completed ones and those held for a payment.
     *
     * @return array<string, array<string, array<string, int>>>
     */
    private function taken(FormInterface $form, FormCapacities $capacities, ?string $excludeSubmission = null): array
    {
        return $capacities->count($this->counter->takenAnswers($form->getUuid(), $this->reservedSince(), $excludeSubmission));
    }

    private function closedNow(FormInterface $form): ?string
    {
        $availability = $form->getAvailabilitySettings();
        $now = $this->clock->now();
        if ($availability->getOpenUntil() !== null && $availability->getOpenUntil() < $now) {
            return self::CLOSED;
        }

        return $availability->getOpenFrom() !== null && $availability->getOpenFrom() > $now ? self::NOT_OPEN : null;
    }

    /**
     * Null when it has none.
     */
    private function formPlacesLeft(FormInterface $form, FormCapacities $capacities, ?string $excludeSubmission = null): ?int
    {
        $max = $form->getAvailabilitySettings()->getMaxRegistrations();

        return $max === null ? null : max(0, $max - $this->placesTaken($form, $capacities, $excludeSubmission));
    }

    /**
     * Counting registrations needs no answers.
     */
    private function placesTaken(FormInterface $form, FormCapacities $capacities, ?string $excludeSubmission = null): int
    {
        return $capacities->countsRows()
            ? $capacities->placesTaken($this->counter->takenAnswers($form->getUuid(), $this->reservedSince(), $excludeSubmission))
            : $this->counter->countRegistrations($form->getUuid(), $this->reservedSince(), $excludeSubmission);
    }

    private function reservedSince(): \DateTimeImmutable
    {
        return $this->clock->now()->modify(\sprintf('-%d minutes', $this->reservationMinutes));
    }
}
