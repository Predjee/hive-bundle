<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockProxy;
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
        #[Autowire(param: 'yiggle_hive.catalog.count_stock')]
        private bool $counted,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if ($this->stock instanceof StockProxy && $this->stock->hasConnections()) {
            return [];
        }
        $own = $this->stock instanceof StockProxy;

        return match (true) {
            $own === $this->counted => [],
            $own => [CheckResult::warning(self::LABEL, 'catalog.count_stock is false, but no other system counts, so nothing ever sells out: connect one with ' . ConnectedStockInterface::class . '.')],
            default => [CheckResult::warning(self::LABEL, \sprintf('%s reads the stock, while editors still have a field for it. Set catalog.count_stock to false, unless it adds to what they fill in.', $this->stock::class))],
        };
    }
}
