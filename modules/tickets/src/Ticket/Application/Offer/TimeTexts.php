<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * Times in words: "Sat 12 Jun 2027", "10:00 – 11:00".
 *
 * @internal
 */
final readonly class TimeTexts
{
    public function __construct(
        private SiteClock $clock,
    ) {
    }

    public function dayOf(TimeSlot $slot): string
    {
        return $this->clock->local($slot->getStartsAt())->format('Y-m-d');
    }

    public function day(TimeSlot $slot, string $locale): string
    {
        return $this->clock->text($slot->getStartsAt(), 'EEEdMMMyyyy', $locale);
    }

    public function time(TimeSlot $slot, string $locale): string
    {
        return $this->clock->text($slot->getStartsAt(), 'jmm', $locale) . ' – ' . $this->clock->text($slot->getEndsAt(), 'jmm', $locale);
    }

    public function full(TimeSlot $slot, string $locale): string
    {
        return $this->day($slot, $locale) . ', ' . $this->time($slot, $locale);
    }
}
