<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;

/**
 * @internal
 */
final readonly class ConnectedCount
{
    public function __construct(
        public ConnectedStockInterface $stock,
        public string $sku,
        public int $units,
    ) {
    }
}
