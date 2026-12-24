<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Yiggle\Hive\Catalog\Domain\Model\Category;

/**
 * Every category as one list, depth first in the order the website lists them (position, then name), each with its
 * depth, its path and how many categories are below it. A search keeps the categories whose path holds it.
 *
 * @internal
 */
final readonly class CategoryOutline
{
    /**
     * @param list<Category> $categories
     *
     * @return list<array{id: string, name: string, path: string, depth: int, parentId: ?string, children: int}>
     */
    public function rows(array $categories, string $locale, ?string $search): array
    {
        $children = [];
        foreach ($categories as $category) {
            $children[$category->getParent()?->getId() ?? ''][] = $category;
        }
        $rows = $this->below($children, '', $locale, 0, []);
        $needle = mb_strtolower(trim($search ?? ''));

        return $needle === '' ? $rows : array_values(array_filter($rows, static fn (array $row): bool => str_contains(mb_strtolower($row['path']), $needle)));
    }

    /**
     * @param array<string, list<Category>> $children by parent id, `''` for the top
     * @param list<string>                  $names    of the parents
     *
     * @return list<array{id: string, name: string, path: string, depth: int, parentId: ?string, children: int}>
     */
    private function below(array $children, string $parentId, string $locale, int $depth, array $names): array
    {
        $level = $children[$parentId] ?? [];
        usort($level, static fn (Category $a, Category $b): int => [$a->getPosition(), self::name($a, $locale)] <=> [$b->getPosition(), self::name($b, $locale)]);
        $rows = [];
        foreach ($level as $category) {
            $path = [...$names, self::name($category, $locale)];
            $rows[] = [
                'id' => $category->getId(),
                'name' => self::name($category, $locale),
                'path' => implode(' › ', $path),
                'depth' => $depth,
                'parentId' => $parentId === '' ? null : $parentId,
                'children' => \count($children[$category->getId()] ?? []),
            ];
            array_push($rows, ...$this->below($children, $category->getId(), $locale, $depth + 1, $path));
        }

        return $rows;
    }

    private static function name(Category $category, string $locale): string
    {
        return $category->getNames()->in($locale) ?? $category->getNames()->first();
    }
}
