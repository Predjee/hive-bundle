<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * @internal
 */
final readonly class CategoryPages
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private Placements $placements,
        private ProductViewProviderInterface $views,
    ) {
    }

    public function page(string $categoryId, string $locale): ?CategoryPage
    {
        $category = $this->categories->get($categoryId);
        $name = $category?->getNames()->in($locale);
        if ($category === null || $name === null) {
            return null;
        }
        $products = [];
        foreach ($this->placements->productsIn($category) as $productId) {
            $view = $this->views->product($productId, $locale);
            if ($view instanceof ProductView && $view->isShown()) {
                $products[] = $view;
            }
        }

        return new CategoryPage($category->getId(), $name, $products, $this->children($category, $locale));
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
}
