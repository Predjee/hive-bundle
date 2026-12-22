<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand;

/**
 * @internal
 */
interface HouseStyleAccessInterface
{
    public function canOpen(): bool;
}
