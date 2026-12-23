<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;

/**
 * @internal
 */
interface CatalogJobRepositoryInterface
{
    public function get(string $id): ?CatalogJob;

    public function add(CatalogJob $job): void;
}
