<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Category;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * A category as the trash keeps it, and the category made again with the same id; under its parent when that still
 * exists, else at the top. A category only goes to the trash without subcategories and products.
 *
 * @internal
 */
final readonly class CategorySnapshots
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {
    }

    /**
     * @return array{id: string, parent: ?string, externalId: ?string, names: array<string, string>, slugs: array<string, string>}
     */
    public function take(Category $category): array
    {
        return [
            'id' => $category->getId(),
            'parent' => $category->getParent()?->getId(),
            'externalId' => $category->getExternalId(),
            'names' => $category->getNames()->all(),
            'slugs' => array_map(strval(...), $category->getSlugs()),
        ];
    }

    /**
     * @param array<array-key, mixed> $snapshot
     *
     * @throws CatalogRuleViolation
     */
    public function restore(array $snapshot): Category
    {
        $parent = \is_string($snapshot['parent'] ?? null) ? $this->categories->get($snapshot['parent']) : null;
        $names = \is_array($snapshot['names'] ?? null) ? array_map(strval(...), $snapshot['names']) : [];
        $slugs = \is_array($snapshot['slugs'] ?? null) ? array_map(strval(...), $snapshot['slugs']) : [];
        $category = Category::create($parent, Labels::of($names), $slugs, \is_string($snapshot['id'] ?? null) ? $snapshot['id'] : null);
        $category->identifyExternally(\is_string($snapshot['externalId'] ?? null) ? $snapshot['externalId'] : null);
        $this->categories->add($category);

        return $category;
    }
}
