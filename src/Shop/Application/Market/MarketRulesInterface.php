<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Market;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Application\Check\CheckResult;

/**
 * What the law of some countries asks of a shop that sells there, as `yiggle:hive:check` compares the setup with it.
 * The EU and the EEA are built in; add your own for other countries. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface MarketRulesInterface
{
    /**
     * @param string $country ISO 3166-1 alpha-2
     */
    public function covers(string $country): bool;

    /**
     * Asked when the shop sells to at least one country it covers.
     *
     * @return list<CheckResult> of what is missing; none when all is there
     */
    public function check(SellingFacts $facts): array;
}
