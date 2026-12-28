<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
final readonly class ProductDirectory implements ProductDirectoryInterface
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private CatalogTrashInterface $trash,
    ) {
    }

    #[\Override]
    public function productIdOf(string $itemId): ?string
    {
        return ($this->products->get($itemId) ?? $this->products->ofVariant($itemId))?->getId();
    }

    #[\Override]
    public function productIdsOf(array $itemIds): array
    {
        return $itemIds === [] ? [] : $this->products->ownersOf($itemIds);
    }

    #[\Override]
    public function skusOf(array $itemIds): array
    {
        return $itemIds === [] ? [] : $this->products->skusOf($itemIds);
    }

    #[\Override]
    public function goneForGood(array $productIds): array
    {
        return $productIds === [] ? [] : array_values(array_diff($productIds, $this->products->ids(), $this->trash->productIds()));
    }

    #[\Override]
    public function itemsWith(array $articleNumbers): array
    {
        $known = $articleNumbers === [] ? [] : $this->products->itemsBySku($articleNumbers);
        $items = [];
        foreach ($articleNumbers as $number) {
            $itemId = $known[mb_strtolower($number)]['itemId'] ?? null;
            if ($itemId !== null) {
                $items[$number] = $itemId;
            }
        }

        return $items;
    }
}
