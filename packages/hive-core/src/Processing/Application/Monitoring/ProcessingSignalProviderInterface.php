<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Figures of your own on *Settings > Processing*. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface ProcessingSignalProviderInterface
{
    /**
     * @return list<Signal>
     */
    public function signals(\DateTimeImmutable $now): array;
}
