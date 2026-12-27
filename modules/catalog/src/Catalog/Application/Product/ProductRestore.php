<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * Makes a product from the trash again, in the categories that still exist, and gives it its page again.
 *
 * @internal
 */
final readonly class ProductRestore
{
    public function __construct(
        private ProductSnapshots $snapshots,
        private Placements $placements,
        private CategoryRepositoryInterface $categories,
        private WebsitePublicationInterface $website,
        private ClockInterface $clock,
        private ProductSideRecords $sideRecords,
    ) {
    }

    /**
     * @param array<array-key, mixed> $snapshot
     */
    public function restore(array $snapshot): Product
    {
        $product = $this->snapshots->restore($snapshot, $this->clock->now());
        $this->placements->placeProduct($product, array_values(array_filter(ProductSnapshots::categories($snapshot), fn (string $id): bool => $this->categories->get($id) !== null)));
        $this->sideRecords->restore($product, $snapshot);
        $this->website->productChanged($product);

        return $product;
    }
}
