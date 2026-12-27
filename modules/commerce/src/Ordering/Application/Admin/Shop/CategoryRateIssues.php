<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tax\Application\Admin\SellerTaxRateSchedule;
use Yiggle\Hive\Tax\Application\ScheduledTaxRate;
use Yiggle\Hive\Tax\Domain\Model\TaxRatePercentage;

/**
 * What the shop should know about the rates of one kind of VAT: a rate missing today, one the administrator set over
 * the bundled rate, and a bundled change coming within the notice period.
 *
 * @internal
 */
final readonly class CategoryRateIssues
{
    /**
     * @var list<ScheduledTaxRate>
     */
    private array $applying;

    /**
     * @param list<ScheduledTaxRate> $schedule every rate, bundled and set by the administrator, oldest first
     */
    public function __construct(
        private TaxCategory $category,
        private array $schedule,
    ) {
        $this->applying = SellerTaxRateSchedule::applying($schedule);
    }

    /**
     * Not every country has every category, so a missing rate only counts for a category a form's prices use.
     *
     * @return list<ShopSetupIssue>
     */
    public function on(\DateTimeImmutable $today, bool $usedByForm, int $noticeDays): array
    {
        $current = $this->rateOn($today);
        if ($current === null && $usedByForm) {
            return [ShopSetupIssue::rateMissing($this->category)];
        }

        $issues = $current === null ? [] : $this->overridden($current, $today);
        $noticeUntil = $today->modify(\sprintf('+%d days', $noticeDays));
        foreach ($this->schedule as $bundled) {
            if (! $bundled->setByAdministrator && $bundled->since > $today) {
                array_push($issues, ...$this->coming($bundled, $current, $noticeUntil));
            }
        }

        return $issues;
    }

    /**
     * @return list<ShopSetupIssue>
     */
    private function overridden(ScheduledTaxRate $current, \DateTimeImmutable $today): array
    {
        $bundledToday = null;
        foreach ($this->schedule as $rate) {
            if (! $rate->setByAdministrator && $rate->since <= $today) {
                $bundledToday = $rate;
            }
        }
        if (! $current->setByAdministrator || $bundledToday === null || $bundledToday->ratePpm === $current->ratePpm) {
            return [];
        }

        return [ShopSetupIssue::rateOverridden($this->category, self::percentage($current), self::percentage($bundledToday))];
    }

    /**
     * @return list<ShopSetupIssue>
     */
    private function coming(ScheduledTaxRate $bundled, ?ScheduledTaxRate $current, \DateTimeImmutable $noticeUntil): array
    {
        $then = $this->rateOn($bundled->since);
        if ($then !== null && $then->setByAdministrator && $then->ratePpm !== $bundled->ratePpm) {
            return [ShopSetupIssue::rateChangeOverridden($this->category, self::percentage($then), self::percentage($bundled), $bundled->since)];
        }
        if ($current !== null && $bundled->since <= $noticeUntil && $current->ratePpm !== $bundled->ratePpm) {
            return [ShopSetupIssue::rateChangeComing($this->category, self::percentage($current), self::percentage($bundled), $bundled->since)];
        }

        return [];
    }

    private function rateOn(\DateTimeImmutable $day): ?ScheduledTaxRate
    {
        $found = null;
        foreach ($this->applying as $rate) {
            if ($rate->since <= $day) {
                $found = $rate;
            }
        }

        return $found;
    }

    private static function percentage(ScheduledTaxRate $rate): string
    {
        return TaxRatePercentage::fromPpm($rate->ratePpm);
    }
}
