<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * @internal
 */
interface ProductTypeRepositoryInterface
{
    public function get(string $id): ?ProductType;

    public function getByCode(string $code): ?ProductType;

    public function add(ProductType $entity): void;

    public function remove(ProductType $entity): void;
}
