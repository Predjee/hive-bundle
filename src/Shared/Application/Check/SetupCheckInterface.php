<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Check;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * What `yiggle:hive:check` and the dashboard say about a part or a bridge, so one that is off is not checked. Autoconfigured services are
 * tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface SetupCheckInterface
{
    public const string TAG = 'yiggle_hive.setup_check';

    /**
     * @return list<CheckResult>
     */
    public function check(): array;
}
