<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shop;

use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;

final class InMemoryStock implements StockInterface
{
    /**
     * @param array<string, int> $onHand
     */
    public function __construct(
        public array $onHand = [],
    ) {
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        return $this->onHand[$itemId] ?? null;
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        return array_intersect_key($this->onHand, array_flip($itemIds));
    }

    #[\Override]
    public function take(string $itemId, int $quantity): void
    {
        if (! isset($this->onHand[$itemId])) {
            return;
        }
        if ($this->onHand[$itemId] < $quantity) {
            throw NotEnoughStock::of($itemId, $quantity);
        }
        $this->onHand[$itemId] -= $quantity;
    }

    #[\Override]
    public function putBack(string $itemId, int $quantity): void
    {
        if (isset($this->onHand[$itemId])) {
            $this->onHand[$itemId] += $quantity;
        }
    }

    #[\Override]
    public function exclusively(string $itemId, callable $operation): mixed
    {
        return $operation($this->onHand($itemId));
    }
}
