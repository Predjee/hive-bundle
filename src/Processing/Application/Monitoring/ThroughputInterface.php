<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * How much went through in a period, for the table on *Settings > Processing*. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface ThroughputInterface
{
    /**
     * @return array<string, int> counts by the key of the row: `yiggle_hive.processing.throughput.<key>` names it
     */
    public function since(\DateTimeImmutable $since): array;
}
