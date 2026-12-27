<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductSearchTexts;
use Yiggle\Hive\Catalog\Application\Stock\ProductStock;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * What the product form holds besides the product's own values: its stock, its search engine texts and what other slices keep with it.
 *
 * @internal
 */
final readonly class ProductFormRecords
{
    public function __construct(
        private ProductStock $stock,
        private ProductSearchTexts $searchTexts,
        private ProductExtensions $extensions,
    ) {
    }

    /**
     * @param array<string, mixed> $form as sent
     */
    public function save(Product $product, ProductChange $change, array $form): void
    {
        $this->stock->apply($product, $change);
        $this->searchTexts->apply($product, $change);
        $this->extensions->save($product, $form, $change->locale);
    }
}
