<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\View\LinkedProductsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * What goes with the products in the cart and is not in it yet: only what can be ordered now, and few enough to look at.
 *
 * @internal
 */
final readonly class CartOffers
{
    /**
     * Enough to have some left when others are sold out.
     */
    private const int LOOKED_AT = 20;

    public function __construct(
        private LinkedProductsInterface $links,
        private SellableItems $items,
        #[Autowire(param: 'yiggle_hive.shop.cart_offers')]
        private int $shown,
    ) {
    }

    /**
     * @return list<CartOffer>
     */
    public function of(CartView $cart, string $locale): array
    {
        if ($this->shown === 0) {
            return [];
        }
        $products = array_filter(array_map(static fn (CartLineView $line): ?ProductView => $line->item?->product, $cart->lines));
        $inCart = array_fill_keys(array_map(static fn (ProductView $product): string => $product->id(), $products), true);
        $links = array_merge(...array_map(static fn (ProductView $product): array => $product->goesWith(), array_values($products)));
        $linked = array_diff_key($this->links->of($links, $locale, self::LOOKED_AT), $inCart);
        $offers = [];
        foreach ($this->items->ofProducts(array_keys($linked), $locale) as $item) {
            $id = $item->product->id();
            if (! $item->isSoldOut() && ! isset($offers[$id])) {
                $offers[$id] = new CartOffer($item->product, $item->shown->isVariant() ? null : $item->id);
            }
        }

        return \array_slice(array_values($offers), 0, $this->shown);
    }
}
