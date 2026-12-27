<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Model\CartLine;
use Yiggle\Hive\Shop\Domain\OwnTexts;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * Changes a cart. The browser says which item and how many; name, price and what is left are looked up.
 *
 * @internal
 */
final readonly class CartEditor
{
    public function __construct(
        private CartRepositoryInterface $carts,
        private SellableItems $items,
        private ItemTerms $terms,
    ) {
    }

    /**
     * Adds units to those already in the cart.
     */
    public function add(string $token, WantedItem $added, string $locale): AddedToCart
    {
        $item = $this->items->one($added->productId, $added->itemId, $locale);
        if ($item === null || $item->isSoldOut()) {
            return AddedToCart::Unavailable;
        }
        $question = $this->terms->of([$item])[$item->id]->question;
        $written = $question === null ? new OwnTexts() : $added->texts->fittedTo(self::within($added->units));
        if ($question?->accepts($written) === false) {
            return AddedToCart::NoText;
        }

        return $this->carts->change($token, static fn (Cart $cart): AddedToCart => self::put($cart, $item, self::within($added->units), $written));
    }

    /**
     * Sets the units of the lines the visitor changed; zero removes one. More than is left becomes what is left. A line
     * that is not for sale can only be removed.
     *
     * @param array<string, int> $units      by item id
     * @param array<string, int> $seen       the price the page showed, by item id: only a price the visitor saw stops
     *                                       being told as changed
     * @param bool               $toCheckout also leaves out what is not for sale, which the cart already said
     * @param array<string, list<int>> $perText the units of each text, by item id
     *
     * @return bool whether every number could be kept
     */
    public function change(string $token, array $units, string $locale, array $seen = [], bool $toCheckout = false, array $perText = []): bool
    {
        $cart = $this->carts->find($token);
        if ($cart === null) {
            return true;
        }
        $items = $this->items->all(self::itemsOf($cart), $locale, $cart->getOrderedWith());
        if ($toCheckout) {
            $forSale = array_filter($items, static fn (SellableItem $item): bool => ! $item->isSoldOut());
            $units = array_map(static fn (): int => 0, array_diff_key(self::itemsOf($cart), $forSale)) + $units;
        }

        return $this->carts->change($token, static function (Cart $cart) use ($units, $items, $seen, $perText): bool {
            $kept = true;
            foreach (array_intersect_key($perText, self::itemsOf($cart)) as $itemId => $numbers) {
                $cart->line($itemId)?->count($numbers);
            }
            foreach (array_intersect_key($units, self::itemsOf($cart)) as $itemId => $wanted) {
                $kept = self::set($cart, $itemId, $items[$itemId] ?? null, $wanted, $seen[$itemId] ?? null) && $kept;
            }

            return $kept;
        });
    }

    /**
     * Today's prices are no news any more, as who changed them is looking at the cart.
     */
    public function acceptPrices(string $token, string $locale): void
    {
        $cart = $this->carts->find($token);
        $items = $cart === null ? [] : $this->items->all(self::itemsOf($cart), $locale, $cart->getOrderedWith());
        if ($items === []) {
            return;
        }
        $this->carts->change($token, static function (Cart $cart) use ($items): void {
            foreach ($cart->getLines() as $line) {
                $item = $items[$line->getItemId()] ?? null;
                if ($item !== null) {
                    $cart->want($line->getProductId(), $item->id, $item->name(), $line->getUnits(), $item->inUnits($line->getUnits())->price);
                }
            }
        });
    }

    /**
     * @param OwnTexts $written for those units; none when the product asks for no text
     */
    private static function put(Cart $cart, SellableItem $item, int $units, OwnTexts $written): AddedToCart
    {
        $line = $cart->line($item->id);
        $texts = $line?->getTexts()->and($written) ?? $written;
        if (($line === null && $cart->isFull()) || $texts->isTooMany()) {
            return AddedToCart::Full;
        }
        $wanted = ($line?->getUnits() ?? 0) + $units;
        $possible = $item->atMost(self::within($wanted));
        $cart->want($item->product->id(), $item->id, $item->name(), $possible, $item->inUnits($possible)->price);
        if ($written->units !== []) {
            $cart->line($item->id)?->write($texts);
        }

        return $possible < $wanted ? AddedToCart::Fewer : AddedToCart::Added;
    }

    /**
     * @return bool whether the number could be kept
     */
    private static function set(Cart $cart, string $itemId, ?SellableItem $item, int $wanted, ?int $seenMinor): bool
    {
        if ($wanted < 1) {
            $cart->remove($itemId);
        }
        $line = $cart->line($itemId);
        if ($line === null || $item === null || $item->isSoldOut()) {
            return true;
        }
        $possible = $item->atMost(self::within($wanted));
        $cart->want($item->product->id(), $itemId, $item->name(), $possible, $seenMinor === $item->inUnits($line->getUnits())->price->minor ? $item->inUnits($possible)->price : $line->getSeen());

        return $possible === $wanted;
    }

    /**
     * @return array<string, string> product id by item id
     */
    private static function itemsOf(Cart $cart): array
    {
        $lines = $cart->getLines();

        return array_combine(array_map(static fn (CartLine $line): string => $line->getItemId(), $lines), array_map(static fn (CartLine $line): string => $line->getProductId(), $lines));
    }

    private static function within(int $units): int
    {
        return max(1, min(Cart::MAX_UNITS, $units));
    }
}
