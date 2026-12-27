<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
final readonly class ProductCollections implements ProductCollectionsInterface
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private ProductTypeRepositoryInterface $types,
        private ShownProductsQueryInterface $products,
    ) {
    }

    #[\Override]
    public function all(string $locale): array
    {
        $categories = array_map(static fn (Category $category): ProductCollection => self::collection(ProductCollectionKind::Category, $category->getId(), self::path($category, $locale)), [...$this->categories->all()]);
        usort($categories, static fn (ProductCollection $one, ProductCollection $other): int => strnatcasecmp($one->name, $other->name));
        $types = array_map(static fn (ProductType $type): ProductCollection => self::collection(ProductCollectionKind::Type, $type->getId(), $type->getLabels()->shownIn($locale)), [...$this->types->all()]);

        return [...$categories, ...$types];
    }

    #[\Override]
    public function productIds(string $key, string $locale, int $limit): array
    {
        $category = self::idIn($key, ProductCollectionKind::Category);
        $type = self::idIn($key, ProductCollectionKind::Type);
        // A key of neither kind must not widen the choice to every product.
        if ($category === null && $type === null) {
            return [];
        }

        return array_column($this->products->find($locale, $category, true, $type === null ? [] : [$type], $limit, 0), 'id');
    }

    #[\Override]
    public function containing(array $productIds): array
    {
        return array_values(array_unique(array_merge(...array_values($this->ofEach($productIds)))));
    }

    #[\Override]
    public function ofEach(array $productIds): array
    {
        $keys = [];
        foreach ($productIds === [] ? [] : $this->products->places($productIds) as ['product' => $product, 'type' => $type, 'path' => $path]) {
            $keys[$product][] = ProductCollectionKind::Type->value . '-' . $type;
            foreach (array_filter(explode('/', $path)) as $category) {
                $keys[$product][] = ProductCollectionKind::Category->value . '-' . $category;
            }
        }

        return array_map(static fn (array $all): array => array_values(array_unique($all)), $keys);
    }

    private static function collection(ProductCollectionKind $kind, string $id, string $name): ProductCollection
    {
        return new ProductCollection($kind->value . '-' . $id, $kind, $name);
    }

    private static function idIn(string $key, ProductCollectionKind $kind): ?string
    {
        $prefix = $kind->value . '-';

        return str_starts_with($key, $prefix) ? substr($key, \strlen($prefix)) : null;
    }

    private static function path(Category $category, string $locale): string
    {
        $name = $category->getNames()->shownIn($locale);
        $parent = $category->getParent();

        return $parent === null ? $name : self::path($parent, $locale) . ' › ' . $name;
    }
}
