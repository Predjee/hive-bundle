<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * The product list as Sulu's list asks for it: a page with its search and filters, or the products a selection
 * field holds; each row with what its columns show.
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
        private CatalogImagesInterface $images,
    ) {
    }

    /**
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, limit: int}
     */
    public function of(Request $request): array
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $search = trim($request->query->getString('search'));
        $locale = ContentLocale::of($request);
        $ids = AdminListResponse::ids($request);
        $result = $ids === null
            ? $this->list->page($locale, $page, $limit, $search === '' ? null : $search, ProductListFilter::fromList($request->query->all('filter')))
            : $this->list->chosen($locale, $ids);
        $types = [];
        foreach ($this->productTypes->all() as $type) {
            $types[$type->getId()] = AdminListResponse::label($type->getLabels(), $locale);
        }

        return [
            'rows' => array_map(fn (array $row): array => [
                'productType' => $types[$row['productType']] ?? '',
                'completeness' => $row['filled'] . '/' . $row['required'],
                'image' => $row['imageId'] === null ? null : $this->images->thumbnail($row['imageId'], $locale),
                'incompleteIn' => strtoupper(implode(', ', $row['incompleteIn'])),
            ] + $row, $result['items']),
            'total' => $result['total'],
            'page' => $page,
            'limit' => $limit,
        ];
    }
}
