<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Official;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Country\EuMemberStates;
use Yiggle\Hive\Tax\Application\TaxRates;

/**
 * A source that fails leaves the findings as they were; nothing it reads is ever charged.
 *
 * @internal
 */
final readonly class TaxRateCheck
{
    public const int DAYS_AHEAD = 365;

    public function __construct(
        private OfficialTaxRateSourceInterface $source,
        private OfficialRateComparison $comparison,
        private TaxRates $rates,
        private TaxRateCheckOutcome $outcome,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return int|null the number of findings, or null when the official rates could not be read
     */
    public function run(): ?int
    {
        $now = $this->clock->now();
        $today = $this->clock->today();
        try {
            $official = $this->source->rates(EuMemberStates::CODES, $today, $today->modify(\sprintf('+%d days', self::DAYS_AHEAD)));
        } catch (OfficialTaxRatesUnavailable $exception) {
            $this->outcome->failed($now, $exception);

            return null;
        }

        // A long-running worker would otherwise compare with the rates it read at start.
        $this->rates->reset();
        $findings = $this->comparison->findings($official, $today);
        $this->outcome->succeeded($now, $findings);

        return \count($findings);
    }
}
