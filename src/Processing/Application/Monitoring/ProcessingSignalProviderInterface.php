<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * @internal
 */
#[AutoconfigureTag]
interface ProcessingSignalProviderInterface
{
    /**
     * @return list<Signal>
     */
    public function signals(\DateTimeImmutable $now): array;

    /**
     * @return array<string, int> thresholds the admin shows in the hints of these signals
     */
    public function thresholds(): array;
}
