<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Official;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Yiggle\Hive\Tax\Domain\Model\TaxRateFinding;
use Yiggle\Hive\Tax\Domain\Repository\TaxRateFindingRepositoryInterface;

/**
 * Stores and logs how a check of the official rates went; a failed one leaves the findings as they were.
 *
 * @internal
 */
final readonly class TaxRateCheckOutcome
{
    public function __construct(
        private TaxRateFindingRepositoryInterface $findings,
        private TaxRateCheckLog $log,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function failed(\DateTimeImmutable $now, OfficialTaxRatesUnavailable $exception): void
    {
        $this->logger->error('Official VAT rates could not be read; findings stay as they were: {reason}', [
            'reason' => $exception->getMessage(),
            'exception' => $exception,
        ]);
        $this->log->failed($now);
    }

    /**
     * @param list<TaxRateFinding> $findings
     */
    public function succeeded(\DateTimeImmutable $now, array $findings): void
    {
        $this->findings->replaceAll($findings);
        $this->log->succeeded($now);
        $this->logger->info('Official VAT rates checked: {count} findings.', [
            'count' => \count($findings),
        ]);
    }
}
