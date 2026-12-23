<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * @internal
 */
interface ProductRepositoryInterface
{
    /**
     * With its variants and values.
     */
    public function get(string $id): ?Product;

    public function add(Product $product): void;

    /**
     * @return list<string>
     */
    public function idsOfType(string $productTypeId): array;

    /**
     * Writes what changed and lets go of the loaded products, for work in batches outside a request.
     */
    public function saveAndForget(): void;

    /**
     * @return list<string>
     */
    public function ids(): array;

    /**
     * Lets go of the loaded products without writing, for reading in batches outside a request.
     */
    public function forget(): void;

    public function remove(Product $product): void;

    /**
     * The id of the product or variant that holds the article number, if another one does.
     */
    public function skuOwner(string $sku): ?string;

    public function byExternalId(string $externalId): ?Product;

    /**
     * The product a variant with this id or external id belongs to.
     */
    public function ofVariant(string $variantIdOrExternalId): ?Product;
}
