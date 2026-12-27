<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Application\Cart\CartLineView;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Cart\ItemTerms;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * What in the visitor's cart has to be sent.
 *
 * @internal
 */
final readonly class GoodsToSend
{
    public function __construct(
        private CurrentCartInterface $current,
        private CartReader $carts,
        private ItemTerms $terms,
        private DeliveryMethodRepositoryInterface $methods,
        private ItemWeight $weight,
    ) {
    }

    /**
     * Null without a visitor who has a cart.
     *
     * @param string $locale when nothing tells in which language the visitor shops
     *
     * @return array{exist: bool, minor: int, grams: int, taxCategory: TaxCategory}|null what the goods cost together, and the first
     *                                                                       rate among theirs, highest first
     */
    public function inCart(string $locale): ?array
    {
        $token = $this->current->token();
        if ($token === null) {
            return null;
        }
        $lines = array_filter($this->carts->of($token, $this->current->locale() ?? $locale)->lines, static fn (CartLineView $line): bool => $line->isForSale());
        $terms = $this->terms->of(array_values(array_filter(array_map(static fn (CartLineView $line): ?SellableItem => $line->item, $lines))));
        $goods = array_filter($lines, static fn (CartLineView $line): bool => $terms[$line->itemId]->needsShipping());
        $categories = array_map(static fn (CartLineView $line): TaxCategory => $terms[$line->itemId]->taxCategory, $goods);

        return [
            'exist' => $goods !== [],
            'grams' => array_sum(array_map(fn (CartLineView $line): int => $line->item === null ? 0 : $line->units * $this->weight->grams($line->item), $goods)),
            'minor' => array_sum(array_map(static fn (CartLineView $line): int => $line->total()->minor ?? 0, $goods)),
            'taxCategory' => array_find(TaxCategory::cases(), static fn (TaxCategory $category): bool => \in_array($category, $categories, true)) ?? TaxCategory::Standard,
        ];
    }

    /**
     * Whether delivery comes on top of what the cart shows.
     */
    public function costExtra(string $locale): bool
    {
        return ($this->inCart($locale)['exist'] ?? false) && array_any($this->methods->all(), static fn (DeliveryMethod $method): bool => $method->isActive());
    }
}
