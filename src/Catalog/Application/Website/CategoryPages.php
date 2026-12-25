<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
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
     */
    public function page(string $categoryId, string $locale, VisitorFilters $filters = new VisitorFilters(), int $page = 1): ?CategoryPage
    {
        $category = $this->categories->get($categoryId);
        $name = $category?->getNames()->in($locale);
        if ($category === null || $name === null) {
            return null;
        }
        if (! $this->search->available()) {
            $products = $this->shown($this->placements->productsIn($category), $locale);

            return new CategoryPage($category->getId(), $name, $products, $this->place($category, $locale), total: \count($products));
        }
        $offered = $category->getFilters();
        $query = $this->filters->query($locale, null, $category->getId(), $filters, self::paging($page), $offered);
        $result = $this->search->search($query);

        return new CategoryPage($category->getId(), $name, $this->shown($result->productIds, $locale), $this->place($category, $locale), $this->filters->block($query, $result, $offered), $result->total);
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

    private function place(Category $category, string $locale): CategoryPlace
    {
        $parent = $category->getParent();
        $parentName = $parent?->getNames()->in($locale);

        return new CategoryPlace($parent !== null && $parentName !== null ? [
            'id' => $parent->getId(),
            'name' => $parentName,
        ] : null, $this->children($category, $locale));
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

    public static function paging(int $page): CatalogPaging
    {
        return new CatalogPaging(self::PAGE_SIZE, (self::reachable($page) - 1) * self::PAGE_SIZE);
    }

    /**
     * Within the pages a visitor can reach, so a made-up page number never asks the database for a huge offset.
     */
    public static function reachable(int $page): int
    {
        return min(max(1, $page), self::MAX_PAGE);
    }
}
