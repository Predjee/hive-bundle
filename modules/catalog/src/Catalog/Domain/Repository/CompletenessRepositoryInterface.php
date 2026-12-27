<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * @internal
 */
interface CompletenessRepositoryInterface
{
    /**
     * @return list<Completeness> of the product and its variants, in every locale recorded
     */
    public function of(Product $product): array;

    public function add(Completeness $completeness): void;

    /**
     * Forgets the product's rows with the product, also where the database does not cascade.
     */
    public function removeOf(Product $product): void;
}
