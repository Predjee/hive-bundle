<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;

/**
 * The agreements that count for somebody, on the prices of the products they are asked for. The lowest price wins; agreements do not
 * add up, and none makes a product dearer.
 *
 * @internal
 */
final readonly class AgreedPrices
{
    /**
     * @param list<PriceAgreement>        $agreements
     * @param array<string, list<string>> $collections the keys of the collections a product is in, by product
     */
    public function __construct(
        private array $agreements = [],
        private array $collections = [],
    ) {
    }

    /**
     * Null when the item is not for sale.
     */
    public function of(PriceHistory $history, string $productId, string $itemId, \DateTimeImmutable $at): ?ItemPrice
    {
        $regular = $history->regular($itemId, $at);
        $current = $history->of($itemId, $at);
        if ($regular === null || $current === null) {
            return null;
        }
        $agreed = $this->steps($productId);
        $one = self::cheapest($agreed, 1, $regular, $current);
        $steps = [];
        $before = $one;
        foreach (array_unique(array_map(static fn (AgreedStep $step): int => $step->from, $agreed)) as $from) {
            $price = self::cheapest($agreed, $from, $regular, $current);
            if ($price->minor < $before->minor) {
                $steps[] = new PriceStep($from, $price);
                $before = $price;
            }
        }

        return new ItemPrice($one, $steps);
    }

    /**
     * What one costs those these count for, or cost before a reduction: what a lower price is compared with.
     */
    public function usual(PriceHistory $history, string $productId, string $itemId, \DateTimeImmutable $at): ?Money
    {
        $one = $this->of($history, $productId, $itemId, $at)?->one;

        return $one !== null && $history->of($itemId, $at)?->minor === $one->minor ? $history->before($itemId, $at) ?? $one : $one;
    }

    /**
     * @return list<AgreedStep> from few units to many
     */
    private function steps(string $productId): array
    {
        $steps = [];
        foreach ($this->agreements as $agreement) {
            if ($agreement->covers($productId, $this->collections[$productId] ?? [])) {
                array_push($steps, ...$agreement->getSteps());
            }
        }
        usort($steps, static fn (AgreedStep $one, AgreedStep $other): int => $one->from <=> $other->from);

        return $steps;
    }

    /**
     * @param list<AgreedStep> $steps
     */
    private static function cheapest(array $steps, int $units, Money $regular, Money $current): Money
    {
        $counting = array_filter($steps, static fn (AgreedStep $step): bool => $step->from <= $units);

        return array_reduce($counting, static function (Money $lowest, AgreedStep $step) use ($regular): Money {
            $price = $step->value->of($regular);

            return $price->minor < $lowest->minor ? $price : $lowest;
        }, $current);
    }
}
