<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Goods;

use Yiggle\Hive\Catalog\Application\Feed\ItemFeedsInterface;
use Yiggle\Hive\Catalog\Application\Feed\StockFeedInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * What goods on the shelves mean for what can be sold. Another system that counts the stock hears of new goods itself.
 *
 * @internal
 */
final readonly class CountedStock
{
    public function __construct(
        private StockInterface $stock,
        private ItemFeedsInterface $feeds,
    ) {
    }

    public function change(string $itemId, int $units): void
    {
        if ($units === 0 || $this->isCountedElsewhere($itemId)) {
            return;
        }
        if ($units > 0) {
            $this->stock->putBack($itemId, $units);

            return;
        }
        // What is missing may be sold already; then there is nothing left to sell, and never less than that.
        $this->stock->exclusively($itemId, function (?int $onHand) use ($itemId, $units): void {
            $gone = min($onHand ?? 0, -$units);
            if ($gone > 0) {
                $this->stock->take($itemId, $gone);
            }
        });
    }

    private function isCountedElsewhere(string $itemId): bool
    {
        try {
            $this->feeds->guard($itemId, StockFeedInterface::FIELD);
        } catch (CatalogRuleViolation) {
            return true;
        }

        return false;
    }
}
