<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Domain\Model\Category;

/**
 * Rows for Sulu's tree list: the children of one parent, or the top level opened down to the expanded categories,
 * siblings by position and then name.
 *
 * @internal
 */
final readonly class CategoryTree
{
    /**
     * @param list<Category> $categories
     * @param array<string>  $expandedIds
     *
     * @return list<array<string, mixed>>
     */
    public function rows(array $categories, string $locale, ?string $parentId, array $expandedIds): array
    {
        $children = [];
        foreach ($categories as $category) {
            $children[$category->getParent()?->getId() ?? ''][] = $category;
        }
        $expanded = array_fill_keys($expandedIds, true);
        $open = [];
        foreach ($categories as $category) {
            if (isset($expanded[$category->getId()])) {
                $open += array_fill_keys(array_filter(explode('/', $category->getParent()?->getPath() ?? '')), true);
            }
        }

        return $this->level($children, $parentId ?? '', $locale, $open);
    }

    /**
     * The categories a selection field holds, in its order, each named with its path ("Clothing › T-shirts") so two
     * with the same name are told apart; one that no longer exists is left out.
     *
     * @param list<Category> $categories
     * @param list<string>   $ids
     *
     * @return list<array{id: string, name: string, hasChildren: false}>
     */
    public function chosen(array $categories, string $locale, array $ids): array
    {
        $byId = [];
        foreach ($categories as $category) {
            $byId[$category->getId()] = $category;
        }
        $rows = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $rows[] = [
                    'id' => $id,
                    'name' => self::path($byId[$id], $locale),
                    'hasChildren' => false,
                ];
            }
        }

        return $rows;
    }

    private static function path(Category $category, string $locale): string
    {
        $names = [];
        for ($one = $category; $one !== null; $one = $one->getParent()) {
            array_unshift($names, $one->getNames()->in($locale) ?? $one->getNames()->first());
        }

        return implode(' › ', $names);
    }

    /**
     * @param array<string, list<Category>> $children by parent id, `''` for the top
     * @param array<string, true>           $open the ids of the categories shown open
     *
     * @return list<array<string, mixed>>
     */
    private function level(array $children, string $parentId, string $locale, array $open): array
    {
        $rows = [];
        $level = $children[$parentId] ?? [];
        usort($level, static fn (Category $a, Category $b): int => [$a->getPosition(), $a->getNames()->in($locale) ?? $a->getNames()->first()] <=> [$b->getPosition(), $b->getNames()->in($locale) ?? $b->getNames()->first()]);
        foreach ($level as $category) {
            $row = [
                'id' => $category->getId(),
                'name' => $category->getNames()->in($locale) ?? $category->getNames()->first(),
                'hasChildren' => isset($children[$category->getId()]),
            ];
            if (isset($open[$category->getId()]) && $row['hasChildren']) {
                $row['_embedded'] = [
                    CatalogAdminKeys::RESOURCE_KEY_CATEGORIES => $this->level($children, $category->getId(), $locale, $open),
                ];
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
