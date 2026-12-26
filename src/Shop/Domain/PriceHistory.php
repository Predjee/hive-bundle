<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\Model\Sale;

/**
 * The prices of a product and its variants in one currency, oldest first. A variant without a price of its own costs
 * what the product says.
 *
 * @internal
 */
final readonly class PriceHistory
{
    /**
     * @param list<Price> $prices        oldest first
     * @param int         $referenceDays how long before a reduction the price it is compared with may be; 0 compares with none
     * @param list<Sale>  $sales         oldest first
     */
    public function __construct(
        private string $productId,
        private array $prices,
        private int $referenceDays,
        private array $sales = [],
    ) {
    }

    /**
     * @return list<string> every item that ever had a price of its own
     */
    public function itemIds(): array
    {
        return array_values(array_unique(array_map(static fn (Price $price): string => $price->getItemId(), $this->prices)));
    }

    /**
     * What the item itself has, without the product's price; null when it has none.
     */
    public function own(string $itemId, \DateTimeImmutable $at): ?Money
    {
        $started = array_filter($this->prices, static fn (Price $price): bool => $price->getItemId() === $itemId && $price->getStartsAt() <= $at);

        return end($started) === false ? null : end($started)->getAmount();
    }

    /**
     * What one unit costs, null when it is not for sale.
     */
    public function of(string $itemId, \DateTimeImmutable $at): ?Money
    {
        $price = $this->regular($itemId, $at);

        return $price === null ? null : $this->saleAt($at)?->getValue()->of($price) ?? $price;
    }

    /**
     * What it costs outside a sale.
     */
    public function regular(string $itemId, \DateTimeImmutable $at): ?Money
    {
        return $this->own($itemId, $at) ?? $this->own($this->productId, $at);
    }

    public function saleAt(\DateTimeImmutable $at): ?Sale
    {
        return array_find(array_reverse($this->sales), static fn (Sale $sale): bool => $sale->hasStarted($at) && ! $sale->hasEnded($at));
    }

    /**
     * The price to compare a reduction with: the lowest of the reference days before the current price started. Null
     * unless that is higher than the current one, so a price that went up or was as low before is no reduction.
     */
    public function before(string $itemId, \DateTimeImmutable $at): ?Money
    {
        $current = $this->of($itemId, $at);
        $moments = $this->momentsUntil($itemId, $at);
        $start = null;
        while ($current !== null && $moments !== []) {
            $moment = array_pop($moments);
            $price = $this->of($itemId, $moment);
            if ($price === null || ! $price->equals($current)) {
                break;
            }
            $start = $moment;
        }

        return $this->referenceDays === 0 || $current === null || $start === null ? null : $this->lowestBefore($itemId, $start, $current);
    }

    private function lowestBefore(string $itemId, \DateTimeImmutable $start, Money $current): ?Money
    {
        $from = $start->modify(\sprintf('-%d days', $this->referenceDays));
        $moments = array_filter($this->momentsUntil($itemId, $start), static fn (\DateTimeImmutable $moment): bool => $moment > $from && $moment < $start);
        $prices = array_filter(array_map(fn (\DateTimeImmutable $moment): ?Money => $this->of($itemId, $moment), [$from, ...$moments]));
        $lowest = $prices === [] ? null : min(array_map(static fn (Money $price): int => $price->minor, $prices));

        return $lowest !== null && $lowest > $current->minor ? new Money($lowest, $current->currency) : null;
    }

    /**
     * @return list<\DateTimeImmutable> when the item's price may have changed, oldest first
     */
    private function momentsUntil(string $itemId, \DateTimeImmutable $at): array
    {
        $moments = [];
        foreach ($this->prices as $price) {
            if (\in_array($price->getItemId(), [$itemId, $this->productId], true) && $price->getStartsAt() <= $at) {
                $moments[] = $price->getStartsAt();
            }
        }
        foreach ($this->sales as $sale) {
            array_push($moments, ...array_filter([$sale->getStartsAt(), $sale->getEndsAt()], static fn (?\DateTimeImmutable $moment): bool => $moment !== null && $moment <= $at));
        }
        sort($moments);

        return $moments;
    }
}
