<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\ProductDraft;

/**
 * @internal
 */
interface ProductDraftRepositoryInterface
{
    public function get(string $productId, string $locale): ?ProductDraft;

    public function save(ProductDraft $draft): void;

    /**
     * @param string|null $locale null for every language
     */
    public function remove(string $productId, ?string $locale = null): void;
}
