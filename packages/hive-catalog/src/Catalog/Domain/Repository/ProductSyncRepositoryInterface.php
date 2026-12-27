<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSync;

/**
 * @internal
 */
interface ProductSyncRepositoryInterface
{
    public function of(Product $product): ?ProductSync;

    public function add(ProductSync $sync): void;

    /**
     * @return list<string> ids of the source's products it did not name since then and that are not known to be gone
     */
    public function unseenSince(string $source, \DateTimeImmutable $since): array;

    /**
     * @return list<string> ids of every product of the source
     */
    public function productsOf(string $source): array;

    public function forget(string $source): void;
}
