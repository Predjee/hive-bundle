<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * The categories a product is in, named in a language, for its page.
 *
 * @internal
 */
final readonly class CatalogPageRecords
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private Placements $placements,
        private CategoryRepositoryInterface $categories,
    ) {
    }

    /**
     * @return array<string, string> category id => name, in the product's order, those named in the language
     */
    public function categoriesOf(string $productId, string $locale): array
    {
        $product = $this->products->get($productId);
        $named = [];
        foreach ($product === null ? [] : $this->placements->categoriesOf($product) as $id) {
            $name = $this->categories->get($id)?->getNames()->in($locale);
            if ($name !== null) {
                $named[$id] = $name;
            }
        }

        return $named;
    }
}
