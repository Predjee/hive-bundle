<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;

/**
 * What fits a product, for its own page: the parts of a car, the cartridges of a printer. It needs the search index.
 *
 * @internal
 */
final readonly class Fitting
{
    public function __construct(
        private FitProperties $fits,
        private CatalogSearchInterface $search,
        private ProductViewsInterface $products,
        #[Autowire(param: 'yiggle_hive.catalog.linked_products')]
        private int $shown,
    ) {
    }

    /**
     * @return array<string, array{products: array<string, ProductView>, total: int}> by the code of the property that says so
     */
    public function to(ProductView $subject): array
    {
        $fitting = [];
        foreach (array_keys($this->search->available() ? $this->fits->naming($subject->identity->productType) : []) as $code) {
            $filters = new CatalogFilterSelection()->thatFit([
                $code => new Subject($subject->id(), $subject->name()),
            ]);
            $result = $this->search->search(new CatalogQuery($subject->locale, filters: $filters, paging: new CatalogPaging($this->shown)));
            if ($result->productIds !== []) {
                $fitting[$code] = [
                    'products' => $this->products->ofProducts($result->productIds, $subject->locale),
                    'total' => $result->total,
                ];
            }
        }

        return $fitting;
    }
}
