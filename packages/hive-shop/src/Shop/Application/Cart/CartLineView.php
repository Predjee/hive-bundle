<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\OwnTexts;

/**
 * A line of the cart as the visitor sees it, worked out anew on every view.
 *
 * @api
 */
final readonly class CartLineView
{
    public string $itemId;

    public int $units;

    /**
     * What the visitor wrote for them.
     */
    public OwnTexts $texts;

    /**
     * @internal the cart makes its lines
     *
     * @param string             $name    as it is now, else as it was when it was added
     * @param SellableItem|null  $item    null when it is not for sale any more
     * @param Money|null         $was     the price the visitor saw earlier, when it is another one now
     * @param list<ReducedUnits> $reduced units among them that cost less by a promotion
     */
    public function __construct(
        WantedItem $wanted,
        public string $name,
        public ?SellableItem $item,
        public ?Money $was = null,
        public array $reduced = [],
    ) {
        $this->itemId = $wanted->itemId;
        $this->units = $wanted->units;
        $this->texts = $wanted->texts;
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

    /**
     * The units by what they cost: those at the full price without a name, then what promotions give.
     *
     * @return list<ReducedUnits>
     */
    public function pieces(): array
    {
        $full = $this->units - array_sum(array_map(static fn (ReducedUnits $piece): int => $piece->units, $this->reduced));

        return $this->item === null ? [] : [...($full > 0 ? [new ReducedUnits($full, $this->item->price, '')] : []), ...$this->reduced];
    }

    /**
     * What it costs without a promotion or a lower price; null when that is the same.
     */
    public function instead(): ?Money
    {
        $total = $this->total();
        $usual = $this->item === null ? 0 : $this->units * $this->item->usual()->minor;

        return $total !== null && $usual > $total->minor ? new Money($usual, $total->currency) : null;
    }

    public function total(): ?Money
    {
        return $this->isForSale() && $this->item !== null ? new Money(array_sum(array_map(static fn (ReducedUnits $piece): int => $piece->units * $piece->price->minor, $this->pieces())), $this->item->price->currency) : null;
    }

    /**
     * In about how many days, when more are ordered than there are; null when all of it can go at once.
     */
    public function laterDays(): ?int
    {
        $later = $this->item?->context->later;

        return $later !== null && $later->inStock < $this->units ? $later->days : null;
    }
}
