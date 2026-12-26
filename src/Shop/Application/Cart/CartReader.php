<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Domain\Model\CartLine;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * A cart with today's names, prices and stock.
 *
 * @internal
 */
final readonly class CartReader
{
    public function __construct(
        private CartRepositoryInterface $carts,
        private SellableItems $items,
        private Prices $prices,
    ) {
    }

    /**
     * An empty cart for a visitor who has none.
     */
    public function of(?string $token, string $locale): CartView
    {
        $cart = $token === null ? null : $this->carts->find($token);
        $lines = $cart?->getLines() ?? [];
        $products = [];
        foreach ($lines as $line) {
            $products[$line->getItemId()] = $line->getProductId();
        }
        $items = $products === [] ? [] : $this->items->all($products, $locale, $cart?->getOrderedWith());

        return new CartView(array_map(static fn (CartLine $line): CartLineView => self::view($line, $items[$line->getItemId()] ?? null), $lines), $this->prices->currency->code);
    }

    private static function view(CartLine $line, ?SellableItem $item): CartLineView
    {
        $seen = $line->getSeen();
        $item = $item?->inUnits($line->getUnits());

        return new CartLineView($line->getItemId(), $item?->name() ?? $line->getName(), $line->getUnits(), $item, $item === null || $item->price->equals($seen) ? null : $seen);
    }
}
