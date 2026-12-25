<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Form;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * The lists of products a form can offer: one per category, with what is below it, and one per product type.
 *
 * @internal
 */
final readonly class ProductLists
{
    /**
     * More is no choice anyone reads in a form.
     */
    public const int MAX_PRODUCTS = 200;

    private const string CATEGORY = 'category-';

    private const string TYPE = 'type-';

    public function __construct(
        private CategoryRepositoryInterface $categories,
        private ProductTypeRepositoryInterface $types,
        private ShownProductsQueryInterface $products,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return array<string, string> name by key
     */
    public function names(string $locale): array
    {
        $categories = [];
        foreach ($this->categories->all() as $category) {
            $categories[self::CATEGORY . $category->getId()] = $this->name('category', self::path($category, $locale), $locale);
        }
        asort($categories, \SORT_NATURAL | \SORT_FLAG_CASE);
        $types = [];
        foreach ($this->types->all() as $type) {
            $types[self::TYPE . $type->getId()] = $this->name('type', $type->getLabels()->shownIn($locale), $locale);
        }

        return $categories + $types;
    }

    /**
     * @return list<string> ids of the products shown in the language
     */
    public function productIds(string $list, string $locale): array
    {
        $category = self::idIn($list, self::CATEGORY);
        $type = self::idIn($list, self::TYPE);
        // A category or type that is gone must not widen the choice to every product.
        if ($category === null && $type === null) {
            return [];
        }

        return array_column($this->products->find($locale, $category, true, $type === null ? [] : [$type], self::MAX_PRODUCTS, 0), 'id');
    }

    private static function idIn(string $list, string $prefix): ?string
    {
        return str_starts_with($list, $prefix) ? substr($list, \strlen($prefix)) : null;
    }

    private static function path(Category $category, string $locale): string
    {
        $name = $category->getNames()->shownIn($locale);
        $parent = $category->getParent();

        return $parent === null ? $name : self::path($parent, $locale) . ' › ' . $name;
    }

    private function name(string $kind, string $name, string $locale): string
    {
        return $this->translator->trans('yiggle_hive.shop.option_list.' . $kind, [
            '%name%' => $name,
        ], 'admin', $locale);
    }
}
