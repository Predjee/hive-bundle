<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Regime\EuVat;

/**
 * `aboveEuThreshold` is the answer to the EU threshold of EUR 10,000 a year in goods sent and digital services to
 * consumers abroad, or an OSS registration.
 *
 * @internal
 */
final readonly class EuVatSeller
{
    /**
     * @param list<string> $registeredOutsideEu countries outside the EU where the seller is registered for VAT
     */
    public function __construct(
        public string $country,
        public bool $aboveEuThreshold = false,
        public array $registeredOutsideEu = [],
    ) {
    }
}
