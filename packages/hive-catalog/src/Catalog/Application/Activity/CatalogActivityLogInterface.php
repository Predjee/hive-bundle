<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Activity;

/**
 * @internal
 */
interface CatalogActivityLogInterface
{
    public function record(CatalogActivity $activity): void;
}
