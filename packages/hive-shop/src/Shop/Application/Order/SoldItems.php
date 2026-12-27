<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Order;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;

/**
 * @internal
 */
final readonly class SoldItems implements SoldItemsInterface
{
    /**
     * Ids are the same in every language.
     */
    private const string ANY_LOCALE = 'en';

    public function __construct(
        private ProductViewsInterface $products,
    ) {
    }

    #[\Override]
    public function referencesOf(array $productIds): array
    {
        $references = [];
        foreach ($this->products->ofProducts($productIds, self::ANY_LOCALE) as $product) {
            $items = [$product->id(), ...array_map(static fn (ProductView $item): string => $item->itemId(), $product->items())];
            array_push($references, ...array_map(static fn (string $id): string => ShopAvailability::reference($id)->value, array_values(array_unique($items))));
        }

        return $references;
    }
}
