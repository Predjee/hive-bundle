<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Category;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryFiltersInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategorySeoInput;
use Yiggle\Hive\Catalog\Application\Admin\SetupFields;
use Yiggle\Hive\Catalog\Application\Search\SearchNumbers;
use Yiggle\Hive\Catalog\Application\Website\CatalogFilter;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\SearchAppearance;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * The category form: a name and URL part per locale, its place among its siblings and its products in order. A move
 * takes the subtree along and is refused under the category itself or deeper than the tree allows.
 *
 * @internal
 */
final readonly class CategoryDataMapper
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private Placements $placements,
        private AttributeRepositoryInterface $attributes,
        private SearchNumbers $numbers,
    ) {
    }

    /**
     * Only filterable properties, numbers of other slices and the stock checkbox can be offered; nothing given keeps what the category has.
     *
     * @throws CatalogRuleViolation
     */
    public function offerFilters(Category $category, CategoryFiltersInput $input): void
    {
        if ($input->filters === null) {
            return;
        }
        $offered = [CatalogFilter::AVAILABLE, ...array_keys($this->numbers->added())];
        foreach ($this->attributes->all() as $attribute) {
            if ($attribute->getFiltering()->isOn()) {
                $offered[] = $attribute->getCode()->value;
            }
        }
        if (array_diff($input->filters, $offered) !== []) {
            throw CatalogRuleViolation::at('filters', 'yiggle_hive.catalog.error.not_a_filter');
        }
        $category->offerFilters(array_values(array_intersect($offered, $input->filters)));
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(CategoryInput $input, CategorySeoInput $seo, string $locale, ?string $parentId = null): Category
    {
        $names = SetupFields::label(Labels::of([]), $locale, $input->name, 'name');
        $category = Category::create($this->parent($parentId), $names, $this->slugs($input, $locale, []));
        $this->apply($category, $input, $seo, $locale);

        return $category;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(Category $category, CategoryInput $input, CategorySeoInput $seo, string $locale): void
    {
        $category->rename(SetupFields::label($category->getNames(), $locale, $input->name, 'name'), $this->slugs($input, $locale, $category->getSlugs()));
        $category->describeForSearch($locale, SearchAppearance::of($seo->seoTitle, $seo->seoDescription, $seo->seoNoIndex, $seo->seoHideInSitemap));
        if ($input->position !== null) {
            $category->moveTo($input->position);
        }
        if (SetupFields::given($input->externalId)) {
            $category->identifyExternally(SetupFields::text($input->externalId));
        }
        if ($input->products !== null) {
            $this->placements->orderCategory($category, $input->products);
        }
    }

    /**
     * Under another parent, or to the top with none; staying where it is changes nothing.
     *
     * @throws CatalogRuleViolation
     */
    public function moveTo(Category $category, ?string $parentId): void
    {
        $parent = $this->parent($parentId);
        if ($parent?->getId() === $category->getParent()?->getId()) {
            return;
        }
        $this->move($category, $parent);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function move(Category $category, ?Category $parent): void
    {
        $below = $this->categories->depthBelow($category);
        $oldDepth = $category->getDepth();
        $oldPath = $category->moveUnder($parent);
        $category->guardDepth($category->getDepth() + $below);
        $this->categories->movePaths($oldPath, $category, $oldDepth);
    }

    private function parent(?string $id): ?Category
    {
        return $id === null || $id === '' ? null : ($this->categories->get($id) ?? throw CatalogRuleViolation::at('parent', 'yiggle_hive.catalog.error.unknown_category'));
    }

    /**
     * @param array<string, string> $current
     *
     * @return array<string, string>
     */
    private function slugs(CategoryInput $input, string $locale, array $current): array
    {
        $slug = SetupFields::text($input->slug);

        return $slug === null ? $current : [
            $locale => $slug,
        ] + $current;
    }
}
