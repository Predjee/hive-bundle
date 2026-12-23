<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * @internal
 */
final readonly class CategoryPages
{
    public const int MAX_PAGE = 500;

    public const int PAGE_SIZE = 24;

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private Placements $placements,
        private ProductViewProviderInterface $views,
        private CatalogSearchInterface $search,
        private CatalogFilters $filters,
    ) {
    }

    /**
     * With a search index the products are filtered as the visitor chose and the page has its filter block; without
     * one they are all listed in the category's order.
     *
     * @param array<array-key, mixed> $choices
     * @param array<array-key, mixed> $ranges
     */
    public function page(string $categoryId, string $locale, array $choices = [], array $ranges = [], int $page = 1): ?CategoryPage
    {
        $category = $this->categories->get($categoryId);
        $name = $category?->getNames()->in($locale);
        if ($category === null || $name === null) {
            return null;
        }
        if (! $this->search->available()) {
            $products = $this->shown($this->placements->productsIn($category), $locale);

            return new CategoryPage($category->getId(), $name, $products, $this->children($category, $locale), total: \count($products));
        }
        $query = $this->filters->query($locale, null, $category->getId(), $choices, $ranges, self::PAGE_SIZE, (self::reachable($page) - 1) * self::PAGE_SIZE);
        $result = $this->search->search($query);

        return new CategoryPage($category->getId(), $name, $this->shown($result->productIds, $locale), $this->children($category, $locale), $this->filters->block($query, $result), $result->total);
    }

    /**
     * @param list<string> $productIds
     *
     * @return list<ProductView>
     */
    public function shown(array $productIds, string $locale): array
    {
        $products = [];
        foreach ($productIds as $productId) {
            $view = $this->views->product($productId, $locale);
            if ($view instanceof ProductView && $view->isShown()) {
                $products[] = $view;
            }
        }

        return $products;
    }

    /**
     * @return array<string, string> id => name, of the subcategories named in the locale
     */
    private function children(Category $category, string $locale): array
    {
        $children = [];
        foreach ($this->categories->all() as $child) {
            $name = $child->getNames()->in($locale);
            if ($child->getParent()?->getId() === $category->getId() && $name !== null) {
                $children[$child->getId()] = $name;
            }
        }

        return $children;
    }

    /**
     * Within the pages a visitor can reach, so a made-up page number never asks the database for a huge offset.
     */
    public static function reachable(int $page): int
    {
        return min(max(1, $page), self::MAX_PAGE);
    }
}
