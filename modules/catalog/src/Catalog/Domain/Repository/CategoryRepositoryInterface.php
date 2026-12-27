<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Category;

/**
 * @internal
 */
interface CategoryRepositoryInterface
{
    public function get(string $id): ?Category;

    /**
     * @return list<Category> with their names, by depth and position
     */
    public function all(): array;

    public function add(Category $category): void;

    public function remove(Category $category): void;

    public function childrenOf(Category $category): int;

    /**
     * The deepest level below the category, 0 without children.
     */
    public function depthBelow(Category $category): int;

    /**
     * Gives the subtree that was at `$oldPath` the category's new path and depth.
     */
    public function movePaths(string $oldPath, Category $category, int $oldDepth): void;
}
