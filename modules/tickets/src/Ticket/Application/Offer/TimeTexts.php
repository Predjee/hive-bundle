<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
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
        private TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
        private MoneyFormatter $money = new MoneyFormatter(),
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
        if ($slot->isAllDay()) {
            return $this->translator->trans('yiggle_hive.tickets.all_day', [], 'yiggle_hive', $locale);
        }

        return $this->clock->text($slot->getStartsAt(), 'jmm', $locale) . ' – ' . $this->clock->text($slot->getEndsAt(), 'jmm', $locale);
    }

    /**
     * What each ticket costs more then, null when it does not.
     */
    public function surcharge(TimeSlot $slot, string $locale): ?string
    {
        return $slot->getSurchargeMinor() === 0 ? null : $this->translator->trans('yiggle_hive.tickets.surcharge', [
            '%amount%' => $this->money->format($slot->getSurchargeMinor(), $this->currency, $locale),
        ], 'yiggle_hive', $locale);
    }

    /**
     * What the cheapest ticket costs at these times, without what is free and what comes on top.
     *
     * @param non-empty-list<TimeSlot> $slots
     */
    public function least(array $slots): ?int
    {
        $now = $this->clock->now();
        $prices = [];
        foreach ($slots[0]->getOccasion()->getKinds() as $kind) {
            if (! $kind->isExtra() && $kind->getPriceMinor() > 0 && $kind->isOnSale() && $kind->isForSaleAt($now)) {
                $prices = [...$prices, ...array_map($kind->priceAt(...), $slots)];
            }
        }

        return $prices === [] ? null : min($prices);
    }

    public function full(TimeSlot $slot, string $locale): string
    {
        return $slot->isAllDay() ? $this->day($slot, $locale) : $this->day($slot, $locale) . ', ' . $this->time($slot, $locale);
    }
}
