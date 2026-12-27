<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Promotion\Promotions;
use Yiggle\Hive\Shop\Domain\Model\CartLine;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;
use Yiggle\Hive\Shop\Domain\TextQuestion;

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
        private Promotions $promotions,
        private ItemTerms $terms,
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
        $units = array_combine(array_map(static fn (CartLine $line): string => $line->getItemId(), $lines), array_map(static fn (CartLine $line): int => $line->getUnits(), $lines));
        $items = $products === [] ? [] : $this->items->all($products, $locale, $cart?->getOrderedWith());
        foreach ($items as $id => $item) {
            $items[$id] = $item->inUnits($units[$id]);
        }
        $promotions = $this->promotions->inCart(array_filter($items, static fn (SellableItem $item): bool => ! $item->isSoldOut()), $units, $locale);

        $terms = $this->terms->of(array_values($items));

        return new CartView(array_map(static fn (CartLine $line): CartLineView => self::view($line, $items[$line->getItemId()] ?? null, $promotions->reduced[$line->getItemId()] ?? [], ($terms[$line->getItemId()] ?? null)?->question), $lines), $this->prices->currency->code, $promotions->oneShort);
    }

    /**
     * @param list<ReducedUnits> $reduced
     */
    private static function view(CartLine $line, ?SellableItem $item, array $reduced, ?TextQuestion $question): CartLineView
    {
        $seen = $line->getSeen();

        return new CartLineView(self::wanted($line), $item?->name() ?? $line->getName(), $item, $item === null || $item->price->equals($seen) ? null : $seen, $reduced, $question);
    }

    private static function wanted(CartLine $line): WantedItem
    {
        return new WantedItem($line->getProductId(), $line->getItemId(), $line->getUnits(), $line->getTexts());
    }
}
