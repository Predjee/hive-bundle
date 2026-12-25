<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;

/**
 * The other shop counts the stock and sells it, so here it is only read.
 */
final readonly class OutsideStock implements StockInterface
{
    public function __construct(
        private OutsideShopApi $api,
        private ProductDirectoryInterface $directory,
    ) {
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        return $this->onHandOf([$itemId])[$itemId] ?? null;
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        $counts = [];
        foreach ($this->directory->skusOf($itemIds) as $itemId => $sku) {
            $left = $this->api->offer($sku)['left'] ?? null;
            if ($left !== null) {
                $counts[$itemId] = $left;
            }
        }

        return $counts;
    }

    #[\Override]
    public function take(string $itemId, int $quantity): void
    {
    }

    #[\Override]
    public function putBack(string $itemId, int $quantity): void
    {
    }

    #[\Override]
    public function exclusively(string $itemId, callable $operation): mixed
    {
        return $operation($this->onHand($itemId));
    }
}
