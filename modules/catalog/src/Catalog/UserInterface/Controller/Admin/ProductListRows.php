<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListPricesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Admin\ProductListView;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * The product list as the workspace and Sulu's selection field ask for it: a page of a view with its search and
 * filters and the count of every view, or the products a selection field holds; each row with what it shows.
 *
 * @internal
 */
final readonly class ProductListRows
{
    /**
     * @param iterable<ProductListPricesInterface> $prices
     */
    public function __construct(
        private ProductListSearch $list,
        private ProductTypeRepositoryInterface $productTypes,
        private AttributeRepositoryInterface $attributes,
        private CatalogImagesInterface $images,
        private TranslatorInterface $translator,
        #[AutowireIterator(ProductListPricesInterface::class)]
        private iterable $prices = [],
    ) {
    }

    /**
     * @param list<string> $productTypeIds only products of these types, for a field that takes no others
     *
     * @return array{rows: list<array<string, mixed>>, total: int, counts: list<array{key: string, label: string, count: int}>}
     */
    public function of(ListQuery $list, string $locale, string $adminLocale, array $productTypeIds = []): array
    {
        $search = $list->search();
        $ids = $list->ids();
        $filter = ProductListFilter::fromList($list->filter)->within($productTypeIds);
        $view = ProductListView::fromQuery($list->chip);
        $result = $ids === null
            ? $this->list->page($locale, $list->page(), $list->limit(), $search, $view->narrow($filter))
            : $this->list->chosen($locale, $ids);
        $types = $this->typeLabels($locale);
        $labels = $this->attributeLabels($locale);
        $prices = $this->pricesOf(array_column($result['items'], 'id'), $locale, $adminLocale);

        $later = $this->list->comeLater($result['items']);

        return [
            'rows' => array_map(fn (array $row): array => [
                'comesLater' => \in_array($row['id'], $later, true),
                'price' => $prices[$row['id']] ?? null,
                'productType' => $types[$row['productType']] ?? '',
                'completeness' => $row['filled'] . '/' . $row['required'],
                'image' => $row['imageId'] === null ? null : $this->images->thumbnail($row['imageId'], $locale),
                'incompleteIn' => strtoupper(implode(', ', $row['incompleteIn'])),
                'missing' => array_map(static fn (string $code): string => $labels[$code] ?? $code, $row['missing']),
            ] + $row, $result['items']),
            'total' => $result['total'],
            'counts' => $ids === null ? $this->counts($locale, $search, $filter, $adminLocale) : [],
        ];
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, string> by product id
     */
    private function pricesOf(array $productIds, string $locale, string $adminLocale): array
    {
        $prices = [];
        foreach ($productIds === [] ? [] : $this->prices as $source) {
            $prices += $source->prices($productIds, $locale, $adminLocale);
        }

        return $prices;
    }

    /**
     * @return array<string, string> by product type id
     */
    private function typeLabels(string $locale): array
    {
        $types = [];
        foreach ($this->productTypes->all() as $type) {
            $types[$type->getId()] = $type->getLabels()->shownIn($locale);
        }

        return $types;
    }

    /**
     * @return array<string, string> by property code
     */
    private function attributeLabels(string $locale): array
    {
        $labels = [];
        foreach ($this->attributes->all() as $attribute) {
            $labels[$attribute->getCode()->value] = $attribute->getLabels()->shownIn($locale);
        }

        return $labels;
    }

    /**
     * Every view with how many products it holds within the search and the filter, named in the admin's language.
     *
     * @return list<array{key: string, label: string, count: int}>
     */
    private function counts(string $locale, ?string $search, ProductListFilter $filter, string $adminLocale): array
    {
        $counts = $this->list->counts($locale, $search, $filter);

        return array_map(fn (ProductListView $view): array => [
            'key' => $view->value,
            'label' => $this->translator->trans($view->label(), [], 'admin', $adminLocale),
            'count' => $counts[$view->value],
        ], ProductListView::cases());
    }
}
