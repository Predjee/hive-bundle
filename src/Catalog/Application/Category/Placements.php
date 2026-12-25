<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Category;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductPlacement;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\PlacementRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Which categories a product is in, and in which order a category lists its products. A product new to a category
 * comes last; one that stays keeps its place.
 *
 * @internal
 */
final readonly class Placements
{
    public function __construct(
        private PlacementRepositoryInterface $placements,
        private CategoryRepositoryInterface $categories,
        private ProductRepositoryInterface $products,
    ) {
    }

    /**
     * @param list<string> $categoryIds
     *
     * @throws CatalogRuleViolation
     */
    public function placeProduct(Product $product, array $categoryIds): void
    {
        $kept = [];
        foreach ($this->placements->ofProduct($product) as $placement) {
            if (\in_array($placement->getCategory()->getId(), $categoryIds, true)) {
                $kept[] = $placement->getCategory()->getId();
                continue;
            }
            $this->placements->remove($placement);
        }
        foreach (array_diff(array_unique($categoryIds), $kept) as $id) {
            $category = $this->categories->get($id) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_category');
            $this->placements->add(new ProductPlacement($product, $category, $this->placements->nextPosition($category)));
        }
    }

    /**
     * @param list<string> $productIds the category's products in their new order; those left out go
     *
     * @throws CatalogRuleViolation
     */
    public function orderCategory(Category $category, array $productIds): void
    {
        $existing = [];
        foreach ($this->placements->inCategory($category) as $placement) {
            $existing[$placement->getProduct()->getId()] = $placement;
        }
        foreach (array_values(array_unique($productIds)) as $position => $id) {
            $placement = $existing[$id] ?? null;
            unset($existing[$id]);
            if ($placement === null) {
                $product = $this->products->get($id) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.invalid_reference');
                $this->placements->add(new ProductPlacement($product, $category, $position));
                continue;
            }
            $placement->moveTo($position);
        }
        foreach ($existing as $left) {
            $this->placements->remove($left);
        }
    }

    /**
     * @return list<string>
     */
    public function categoriesOf(Product $product): array
    {
        return array_map(static fn (ProductPlacement $placement): string => $placement->getCategory()->getId(), $this->placements->ofProduct($product));
    }

    /**
     * The product's categories and their ancestors, so a category finds the products below it.
     *
     * @return list<string>
     */
    public function withAncestors(Product $product): array
    {
        $ids = [];
        foreach ($this->categoriesOf($product) as $id) {
            $path = $this->categories->get($id)?->getPath() ?? '';
            array_push($ids, ...array_filter(explode('/', $path)));
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<string> in order
     */
    public function productsIn(Category $category): array
    {
        return array_map(static fn (ProductPlacement $placement): string => $placement->getProduct()->getId(), $this->placements->inCategory($category));
    }
}
