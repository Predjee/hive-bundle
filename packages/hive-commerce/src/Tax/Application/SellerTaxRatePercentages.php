<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application;

use Yiggle\Hive\Form\Application\Pricing\TaxRatePercentagesInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * @internal
 */
final readonly class SellerTaxRatePercentages implements TaxRatePercentagesInterface
{
    public function __construct(
        private TaxRates $rates,
        private SellerTaxProfileInterface $seller,
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    #[\Override]
    public function current(): array
    {
        $country = $this->seller->getJurisdiction()->country;
        $percentages = [];
        foreach ([TaxCategory::Standard, TaxCategory::Reduced, TaxCategory::SecondReduced] as $category) {
            $rate = $this->rates->rateFor($country, $category, $this->clock->today());
            if ($rate !== null) {
                $percentages[$category->value] = new TaxDecision($category, $rate->ratePpm, TaxJurisdiction::country($country), TaxScheme::Origin)->getPercentage();
            }
        }
        $percentages[TaxCategory::Zero->value] = '0';

        return $percentages;
    }
}
