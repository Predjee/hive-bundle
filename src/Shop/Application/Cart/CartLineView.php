<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * A line of the cart as the visitor sees it, worked out anew on every view.
 *
 * @api
 */
final readonly class CartLineView
{
    /**
     * @param string            $name  as it is now, else as it was when it was added
     * @param SellableItem|null $item  null when it is not for sale any more
     * @param Money|null        $was   the price the visitor saw earlier, when it is another one now
     */
    public function __construct(
        public string $itemId,
        public string $name,
        public int $units,
        public ?SellableItem $item,
        public ?Money $was = null,
    ) {
    }

    /**
     * Whether it can be ordered as it is.
     */
    public function isOrderable(): bool
    {
        return $this->isForSale() && ! $this->isTooMany();
    }

    /**
     * Sold out or gone lines stay visible until the visitor removes them, and never count.
     */
    public function isForSale(): bool
    {
        return $this->item !== null && ! $this->item->isSoldOut();
    }

    /**
     * Whether fewer are left than the visitor wants.
     */
    public function isTooMany(): bool
    {
        return $this->isForSale() && $this->item?->atMost($this->units) !== $this->units;
    }

    /**
     * What is left, once the visitor wants all of it or more; null when there is nothing to say.
     */
    public function onlyLeft(): ?int
    {
        return $this->isForSale() && $this->item?->left !== null && $this->item->left <= $this->units ? $this->item->left : null;
    }

    public function total(): ?Money
    {
        return $this->isForSale() && $this->item !== null ? new Money($this->item->price->minor * $this->units, $this->item->price->currency) : null;
    }
}
