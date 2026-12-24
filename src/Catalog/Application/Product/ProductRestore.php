<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * Makes a product from the trash again, in the categories that still exist, and gives it its page again.
 *
 * @internal
 */
final readonly class ProductRestore
{
    /**
     * The key of a trash snapshot that holds the stock by item id.
     */
    public const string STOCK = 'stock';

    public function __construct(
        private ProductSnapshots $snapshots,
        private Placements $placements,
        private CategoryRepositoryInterface $categories,
        private WebsitePublicationInterface $website,
        private ClockInterface $clock,
        private StockRepositoryInterface $stock,
    ) {
    }

    /**
     * @param array<array-key, mixed> $snapshot
     */
    public function restore(array $snapshot): Product
    {
        $product = $this->snapshots->restore($snapshot, $this->clock->now());
        $this->placements->placeProduct($product, array_values(array_filter(ProductSnapshots::categories($snapshot), fn (string $id): bool => $this->categories->get($id) !== null)));
        $this->restoreStock($product, \is_array($snapshot[self::STOCK] ?? null) ? $snapshot[self::STOCK] : []);
        $this->website->productChanged($product);

        return $product;
    }

    /**
     * Variants made again keep their ids, so their counts find them; a count whose item is gone is left out.
     *
     * @param array<array-key, mixed> $counts
     */
    private function restoreStock(Product $product, array $counts): void
    {
        foreach ($counts as $itemId => $onHand) {
            $variant = array_find($product->getVariants(), static fn (Variant $variant): bool => $variant->getId() === (string) $itemId);
            if (\is_int($onHand) && ($variant !== null || (string) $itemId === $product->getId())) {
                $this->stock->add(Stock::count($product, $variant, $onHand));
            }
        }
    }
}
