<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Category;

use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * The category form: a name and URL part per locale, its parent, its place among its siblings and its products in
 * order. A move takes the subtree along and is refused under the category itself or deeper than the tree allows.
 *
 * @internal
 */
final readonly class CategoryDataMapper
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private Placements $placements,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(AdminInput $input): Category
    {
        $names = Labels::required($input->labels('name', Labels::of([]))->all());
        $category = Category::create($this->parent($input), $names, $this->slugs($input, []));
        $this->apply($category, $input, false);

        return $category;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(Category $category, AdminInput $input, bool $mayMove = true): void
    {
        $category->rename($input->labels('name', $category->getNames()), $this->slugs($input, $category->getSlugs()));
        if ($mayMove && $input->has('parent') && $this->parent($input)?->getId() !== $category->getParent()?->getId()) {
            $this->move($category, $this->parent($input));
        }
        if ($input->has('position')) {
            $category->moveTo((int) $input->string('position'));
        }
        if ($input->has('externalId')) {
            $category->identifyExternally($input->string('externalId'));
        }
        if ($input->has('products')) {
            $this->placements->orderCategory($category, array_values(array_filter($input->array('products'), is_string(...))));
        }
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

    private function parent(AdminInput $input): ?Category
    {
        $id = $input->string('parent');

        return $id === null ? null : ($this->categories->get($id) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_category'));
    }

    /**
     * @param array<string, string> $current
     *
     * @return array<string, string>
     */
    private function slugs(AdminInput $input, array $current): array
    {
        $slug = $input->string('slug');

        return $slug === null ? $current : [
            $input->locale() => $slug,
        ] + $current;
    }
}
