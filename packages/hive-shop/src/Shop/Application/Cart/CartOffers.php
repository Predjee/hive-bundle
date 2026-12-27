<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\View\LinkedProductsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Order\BoughtTogetherInterface;

/**
 * What goes with the products in the cart and is not in it yet, first what an editor linked and then what others bought with it: only what can be ordered now, and few enough to look at.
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
        private BoughtTogetherInterface $together,
        private ItemTerms $terms,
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
        $items = array_filter($this->items->ofProducts($this->candidates($cart, $locale), $locale), static fn (SellableItem $item): bool => ! $item->isSoldOut());
        $terms = $this->terms->of(array_values($items));
        $offers = [];
        foreach ($items as $item) {
            $offers[$item->product->id()] ??= new CartOffer($item->product, $item->shown->isVariant() || $terms[$item->id]->question !== null ? null : $item->id);
        }

        return \array_slice(array_values($offers), 0, $this->shown);
    }

    /**
     * @return list<string> ids of products that are not in the cart, the best first
     */
    private function candidates(CartView $cart, string $locale): array
    {
        $products = array_filter(array_map(static fn (CartLineView $line): ?ProductView => $line->item?->product, $cart->lines));
        $inCart = array_values(array_unique(array_map(static fn (ProductView $product): string => $product->id(), $products)));
        $links = array_merge(...array_map(static fn (ProductView $product): array => $product->goesWith(), array_values($products)));
        $linked = array_diff(array_map(strval(...), array_keys($this->links->of($links, $locale, self::LOOKED_AT))), $inCart);
        $bought = \count($linked) >= $this->shown ? [] : array_diff($this->together->with($inCart, self::LOOKED_AT), $inCart);

        return array_values(array_unique([...$linked, ...$bought]));
    }
}
