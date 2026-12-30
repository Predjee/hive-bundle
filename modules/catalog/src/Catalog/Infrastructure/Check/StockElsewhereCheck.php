<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Check;

use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;
use Yiggle\Hive\Catalog\Application\Set\SetStock;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockOnTopInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Whether the stock editors can fill in is the stock that is read.
 *
 * @internal
 */
final readonly class StockElsewhereCheck implements SetupCheckInterface
{
    private const string LABEL = 'Stock';

    public function __construct(
        private StockInterface $stock,
        private StockUse $use,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $stock = $this->stock;
        while ($stock instanceof StockOnTopInterface) {
            $stock = $stock->below();
        }
        if (! $this->use->shown || ($stock instanceof SetStock && $stock->hasConnections())) {
            return [];
        }
        $own = $stock instanceof SetStock;

        return match (true) {
            $own === $this->use->entered => [],
            $own => [CheckResult::warning(self::LABEL, 'catalog.count_stock is false, but no other system counts, so nothing ever sells out: connect one with ' . ConnectedStockInterface::class . '.')],
            default => [CheckResult::warning(self::LABEL, \sprintf('%s reads the stock, while editors still have a field for it. Set catalog.count_stock to false, unless it adds to what they fill in.', $stock::class))],
        };
    }
}
