<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Admin\ProductListView;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * The product list as the workspace and Sulu's selection field ask for it: a page of a view with its search and
 * filters and the count of every view, or the products a selection field holds; each row with what it shows.
 *
 * @internal
 */
final readonly class ProductListRows
{
    private const int MAX_LIMIT = 100;

    private const int DEFAULT_LIMIT = 20;

    public function __construct(
        private ProductListSearch $list,
        private ProductTypeRepositoryInterface $productTypes,
        private AttributeRepositoryInterface $attributes,
        private CatalogImagesInterface $images,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, limit: int, counts: list<array{key: string, label: string, count: int}>}
     */
    public function of(Request $request): array
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $search = trim($request->query->getString('search'));
        $search = $search === '' ? null : $search;
        $locale = ContentLocale::of($request);
        $ids = AdminListResponse::ids($request);
        $filter = ProductListFilter::fromList($request->query->all('filter'));
        $view = ProductListView::fromQuery($request->query->getString('chip'));
        $result = $ids === null
            ? $this->list->page($locale, $page, $limit, $search, $view->narrow($filter))
            : $this->list->chosen($locale, $ids);
        $types = $this->typeLabels($locale);
        $labels = $this->attributeLabels($locale);

        return [
            'rows' => array_map(fn (array $row): array => [
                'productType' => $types[$row['productType']] ?? '',
                'completeness' => $row['filled'] . '/' . $row['required'],
                'image' => $row['imageId'] === null ? null : $this->images->thumbnail($row['imageId'], $locale),
                'incompleteIn' => strtoupper(implode(', ', $row['incompleteIn'])),
                'missing' => array_map(static fn (string $code): string => $labels[$code] ?? $code, $row['missing']),
            ] + $row, $result['items']),
            'total' => $result['total'],
            'page' => $page,
            'limit' => $limit,
            'counts' => $ids === null ? $this->counts($locale, $search, $filter, $request->getLocale()) : [],
        ];
    }

    /**
     * @return array<string, string> by product type id
     */
    private function typeLabels(string $locale): array
    {
        $types = [];
        foreach ($this->productTypes->all() as $type) {
            $types[$type->getId()] = AdminListResponse::label($type->getLabels(), $locale);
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
            $labels[$attribute->getCode()->value] = AdminListResponse::label($attribute->getLabels(), $locale);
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
