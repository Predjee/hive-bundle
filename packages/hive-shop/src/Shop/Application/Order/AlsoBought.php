<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Order;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;

/**
 * What customers also bought and can order now.
 *
 * @internal
 */
final readonly class AlsoBought
{
    /**
     * Enough to have some left when others are sold out or no longer sold.
     */
    private const int LOOKED_AT = 20;

    public function __construct(
        private BoughtTogetherInterface $together,
        private SellableItems $items,
        #[Autowire(param: 'yiggle_hive.shop.cart_offers')]
        private int $shown,
    ) {
    }

    /**
     * @param list<string> $without ids of products that are shown already
     *
     * @return array<string, ProductView> by product id
     */
    public function with(ProductView $product, array $without): array
    {
        $ids = array_values(array_diff($this->together->with([$product->id()], self::LOOKED_AT), $without));
        $orderable = array_filter($ids === [] ? [] : $this->items->ofProducts($ids, $product->locale), static fn (SellableItem $item): bool => ! $item->isSoldOut());
        $products = [];
        foreach ($orderable as $item) {
            $products[$item->product->id()] = $item->product;
        }

        return \array_slice($products, 0, $this->shown, true);
    }
}
