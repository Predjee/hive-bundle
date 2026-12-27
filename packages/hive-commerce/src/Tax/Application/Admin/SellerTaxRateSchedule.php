<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Admin;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tax\Application\ScheduledTaxRate;
use Yiggle\Hive\Tax\Application\TaxRates;
use Yiggle\Hive\Tax\Domain\Model\TaxRatePercentage;

/**
 * Only an administrator's entry that has not taken effect can be removed.
 *
 * @internal
 * @phpstan-type TaxRateRow array{id: int|null, rate: string, since: string, setByYou: bool, removable: bool}
 * @phpstan-type CategoryRates array{category: string, current: TaxRateRow|null, upcoming: list<TaxRateRow>}
 * @phpstan-type RateType array{category: string, suggestion: string|null}
 */
final readonly class SellerTaxRateSchedule
{
    public const array CATEGORIES = [TaxCategory::Standard, TaxCategory::Reduced, TaxCategory::SecondReduced];

    public function __construct(
        private TaxRates $rates,
        private SiteClock $clock,
    ) {
    }

    /**
     * The suggestion is the rate that applies today.
     *
     * @return list<RateType>
     */
    public function types(string $country): array
    {
        $today = $this->clock->today();

        return array_map(fn (TaxCategory $category): array => [
            'category' => $category->value,
            'suggestion' => ($rate = $this->rates->rateFor($country, $category, $today)) === null
                ? null
                : TaxRatePercentage::fromPpm($rate->ratePpm),
        ], self::CATEGORIES);
    }

    /**
     * @return list<CategoryRates> only the categories the country has a rate for
     */
    public function of(string $country): array
    {
        // Read right after a change was flushed, so the cached schedule may be outdated.
        $this->rates->reset();
        $today = $this->clock->today();

        $categories = [];
        foreach (self::CATEGORIES as $category) {
            $schedule = self::schedule($category, self::applying($this->rates->schedule($country, $category)), $today);
            if ($schedule !== null) {
                $categories[] = $schedule;
            }
        }

        return $categories;
    }

    /**
     * @param list<ScheduledTaxRate> $schedule
     * @return list<ScheduledTaxRate>
     */
    public static function applying(array $schedule): array
    {
        $byDate = [];
        foreach ($schedule as $rate) {
            $byDate[$rate->since->format('Y-m-d')] = $rate;
        }

        return array_values($byDate);
    }

    /**
     * The rate that applies today and those that will; null for a category the country has no rate for.
     *
     * @param list<ScheduledTaxRate> $rates oldest first
     *
     * @return CategoryRates|null
     */
    private static function schedule(TaxCategory $category, array $rates, \DateTimeImmutable $today): ?array
    {
        $current = null;
        $upcoming = [];
        foreach ($rates as $rate) {
            if ($rate->since <= $today) {
                $current = $rate;
                continue;
            }
            $upcoming[] = self::row($rate, true);
        }
        if ($current === null && $upcoming === []) {
            return null;
        }

        return [
            'category' => $category->value,
            'current' => $current === null ? null : self::row($current, false),
            'upcoming' => $upcoming,
        ];
    }

    /**
     * @return TaxRateRow
     */
    private static function row(ScheduledTaxRate $rate, bool $upcoming): array
    {
        return [
            'id' => $rate->entryId,
            'rate' => TaxRatePercentage::fromPpm($rate->ratePpm),
            'since' => $rate->since->format('Y-m-d'),
            'setByYou' => $rate->setByAdministrator,
            'removable' => $upcoming && $rate->setByAdministrator && $rate->entryId !== null,
        ];
    }
}
