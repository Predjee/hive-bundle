<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain\Repository;

use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;

/**
 * @internal
 */
interface ReturnSettingsRepositoryInterface
{
    /**
     * A new one while nobody saved any.
     */
    public function get(): ReturnSettings;

    public function save(ReturnSettings $settings): void;
}
