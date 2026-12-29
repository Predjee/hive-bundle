<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * @internal
 */
final readonly class TimeEditor
{
    private Currency $currency;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TicketRepositoryInterface $tickets,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * Moved, everybody who has a ticket for it comes at the new time. Doors hear it like any other change.
     */
    public function change(TimeSlot $slot, TimeInput $input): void
    {
        $slot->offer($input->places, $slot->getPart() === null ? $this->currency->toMinor($input->surcharge ?? 0) : 0);
        $slot->close($input->closed ?? $slot->isClosed());
        $slot->leaveToHand();
        $starts = $this->clock->read($input->from) ?? $slot->getStartsAt();
        $ends = $this->clock->read($input->until) ?? $slot->getEndsAt();
        if ($starts->getTimestamp() === $slot->getStartsAt()->getTimestamp() && $ends->getTimestamp() === $slot->getEndsAt()->getTimestamp()) {
            return;
        }
        if ($starts >= $ends) {
            throw OccasionNotChanged::because('time_ends_first');
        }
        if (array_any($this->occasions->slotsFor($slot->getOccasion(), $slot->getPart(), $starts, $ends), static fn (TimeSlot $other): bool => $other !== $slot && self::keyOf($other) === self::key($starts, $ends))) {
            throw OccasionNotChanged::because('time_there');
        }
        $slot->moveTo($starts, $ends);
        $this->tickets->changedAt($slot, $this->clock->now());
    }

    private static function keyOf(TimeSlot $slot): string
    {
        return self::key($slot->getStartsAt(), $slot->getEndsAt());
    }

    private static function key(\DateTimeImmutable $starts, \DateTimeImmutable $ends): string
    {
        return $starts->getTimestamp() . '-' . $ends->getTimestamp();
    }
}
