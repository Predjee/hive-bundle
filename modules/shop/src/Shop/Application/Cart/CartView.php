<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * The cart as the visitor sees it.
 *
 * @api
 */
final readonly class CartView
{
    /**
     * @param list<CartLineView> $lines
     * @param string             $currency the shop's
     * @param list<string>       $oneShort promotions that give more for one unit more
     */
    public function __construct(
        public array $lines,
        private string $currency,
        public array $oneShort = [],
    ) {
    }

    /**
     * What the products cost together, without delivery.
     */
    public function total(): Money
    {
        return new Money(array_sum(array_map(static fn (CartLineView $line): int => $line->total()->minor ?? 0, $this->lines)), $this->currency);
    }

    /**
     * What the lower prices and promotions save together; null when nothing does.
     */
    public function saved(): ?Money
    {
        $saved = array_sum(array_map(static fn (CartLineView $line): int => $line->instead() === null ? 0 : $line->instead()->minor - ($line->total()->minor ?? 0), $this->lines));

        return $saved > 0 ? new Money($saved, $this->currency) : null;
    }

    /**
     * How many units can be ordered.
     */
    public function units(): int
    {
        return array_sum(array_map(static fn (CartLineView $line): int => $line->isForSale() ? $line->units : 0, $this->lines));
    }

    /**
     * Whether it can be ordered with nothing left to tell the visitor first.
     */
    public function isReady(): bool
    {
        return $this->lines !== [] && array_all($this->lines, static fn (CartLineView $line): bool => $line->isOrderable() && $line->was === null);
    }

    public function isOrderable(): bool
    {
        return $this->units() > 0 && ! array_any($this->lines, static fn (CartLineView $line): bool => $line->isTooMany());
    }
}
