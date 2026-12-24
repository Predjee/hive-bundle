<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * @internal
 */
final readonly class CatalogStock implements StockInterface
{
    public function __construct(
        private StockRepositoryInterface $stock,
        private StockWriter $writer,
    ) {
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        return $this->stock->onHand($itemId);
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        return $this->stock->onHandOf($itemIds);
    }

    #[\Override]
    public function take(string $itemId, int $quantity): void
    {
        $changed = $this->stock->adjust($itemId, -max(0, $quantity));
        if ($changed !== null) {
            $this->writer->changed($itemId, $changed);
        }
    }
}
