<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Country\EuMemberStates;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tax\Application\Admin\SellerTaxRateSchedule;
use Yiggle\Hive\Tax\Application\Official\ShopTaxRateFindings;
use Yiggle\Hive\Tax\Application\Sales;
use Yiggle\Hive\Tax\Application\TaxRates;

/**
 * Business details only while invoices are on, and for a form only when it is paid online and sends invoices. Rate
 * issues only for a seller charging tax on prices that carry it; unchecked VAT numbers only for a form selling to
 * businesses in other EU countries from a seller in the EU.
 *
 * @internal
 */
final readonly class ShopSetupCheck
{
    public const int NOTICE_DAYS = 60;

    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
        private TaxRates $rates,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.enabled')]
        private bool $invoices,
        private ?ShopTaxRateFindings $officialRates = null,
    ) {
    }

    /**
     * @param PaymentSettings|null $form the Payment tab answers of the form the issues are shown for
     * @param Sales|null $sales who that form sells what to, and where
     * @param list<TaxCategory>|null $categories the kinds of VAT that form's prices use; null for every kind
     * @param bool $sendsInvoices whether that form answers "Send an invoice?" with yes
     * @return list<ShopSetupIssue>
     */
    public function issues(?PaymentSettings $form = null, ?Sales $sales = null, ?array $categories = null, bool $sendsInvoices = false): array
    {
        $settings = $this->settings->find();
        if ($settings === null) {
            return $categories === [] && ! $sendsInvoices ? [] : [ShopSetupIssue::notSetUp()];
        }
        $invoiced = $form === null || ($form->getPaymentMode() === PaymentMode::Online && $sendsInvoices);

        return [...($invoiced ? $this->detailIssues($settings) : []), ...$this->taxIssues($settings, $sales, $categories)];
    }

    /**
     * @return list<ShopSetupIssue>
     */
    private function detailIssues(ShopSettings $settings): array
    {
        $missing = $this->invoices ? ShopSettingsSummaries::missingDetails($settings) : [];

        return $missing === [] ? [] : [ShopSetupIssue::missingDetails($missing)];
    }

    /**
     * @param list<TaxCategory>|null $categories
     * @return list<ShopSetupIssue>
     */
    private function taxIssues(ShopSettings $settings, ?Sales $sales, ?array $categories): array
    {
        if (! $settings->tax()->chargesTax() || $categories === []) {
            return [];
        }
        $issues = [...self::salesIssues($settings, $sales), ...$this->rateIssues($settings->business()->country(), $categories)];
        $differences = \count($this->officialRates?->open() ?? []);

        return $differences > 0 ? [...$issues, ShopSetupIssue::officialRatesDiffer($differences)] : $issues;
    }

    /**
     * @return list<ShopSetupIssue>
     */
    private static function salesIssues(ShopSettings $settings, ?Sales $sales): array
    {
        if ($sales === null || ! EuMemberStates::contains($settings->business()->country())) {
            return [];
        }

        $issues = [];
        if (self::sellsToEuBusinesses($sales) && ! $settings->tax()->checksVatNumbers()) {
            $issues[] = ShopSetupIssue::vatNumbersUnchecked();
        }
        if ($sales->isAbroad() && $sales->sellsAnyOf(SupplyKind::followingTheThreshold()) && ! $settings->tax()->hasAnsweredEuThreshold()) {
            $issues[] = ShopSetupIssue::euThresholdUnanswered();
        }

        return $issues;
    }

    /**
     * @param list<TaxCategory>|null $categories
     * @return list<ShopSetupIssue>
     */
    private function rateIssues(string $country, ?array $categories): array
    {
        $this->rates->reset();
        $today = $this->clock->today();
        $issues = [];
        foreach (SellerTaxRateSchedule::CATEGORIES as $category) {
            if ($categories === null || \in_array($category, $categories, true)) {
                $rates = new CategoryRateIssues($category, $this->rates->schedule($country, $category));
                array_push($issues, ...$rates->on($today, $categories !== null, self::NOTICE_DAYS));
            }
        }

        return $issues;
    }

    private static function sellsToEuBusinesses(Sales $sales): bool
    {
        return $sales->buyers->includesBusinesses()
            && $sales->isAbroad()
            && array_filter($sales->kinds, static fn (SupplyKind $kind): bool => $kind->dependsOnVatNumber()) !== [];
    }
}
