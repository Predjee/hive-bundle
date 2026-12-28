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

    /**
     * Many products at once, with their variants and values, in the order of the ids; ids without a product are left
     * out.
     *
     * @param list<string> $ids
     *
     * @return list<Product>
     */
    public function ofIds(array $ids): array;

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

    /**
     * @param list<string> $ownerIds ids of products and variants
     *
     * @return array<string, string> article number by owner id
     */
    public function skusOf(array $ownerIds): array;

    /**
     * @param list<string> $skus
     *
     * @return array<string, array{itemId: string, productId: string}> by article number in lower case
     */
    public function itemsBySku(array $skus): array;

    public function byExternalId(string $externalId): ?Product;

    /**
     * The product a variant with this id or external id belongs to.
     */
    public function ofVariant(string $variantIdOrExternalId): ?Product;

    /**
     * @param non-empty-list<string> $itemIds of products and variants, or the external id of a variant
     *
     * @return array<string, string> the id of the product, by item
     */
    public function ownersOf(array $itemIds): array;
}
