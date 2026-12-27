<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockProxy;

/**
 * The stock of a set follows from its parts: there are as many as the parts are enough for, and selling one takes its parts.
 *
 * @internal
 */
final readonly class SetStock implements StockInterface
{
    public function __construct(
        private StockProxy $stock,
        private SetPartsInterface $sets,
    ) {
    }

    public function hasConnections(): bool
    {
        return $this->stock->hasConnections();
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        return $this->onHandOf([$itemId])[$itemId] ?? null;
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        $sets = $this->sets->of($itemIds);
        $plain = array_values(array_filter($itemIds, static fn (string $id): bool => ! isset($sets[$id])));
        if ($sets === []) {
            return $this->stock->onHandOf($plain);
        }
        $parts = array_map(strval(...), array_keys(array_replace(...array_values($sets))));
        $counts = $this->stock->onHandOf(array_values(array_unique([...$plain, ...$parts])));

        return array_intersect_key($counts, array_flip($plain)) + $this->sets->enoughFor($sets, $counts);
    }

    #[\Override]
    public function take(string $itemId, int $quantity): void
    {
        foreach ($this->partsOf($itemId) as $partId => $units) {
            $this->stock->take($partId, $units * $quantity);
        }
    }

    #[\Override]
    public function putBack(string $itemId, int $quantity): void
    {
        foreach ($this->partsOf($itemId) as $partId => $units) {
            $this->stock->putBack($partId, $units * $quantity);
        }
    }

    #[\Override]
    public function exclusively(string $itemId, callable $operation): mixed
    {
        $sets = $this->sets->of([$itemId]);
        if ($sets === []) {
            return $this->stock->exclusively($itemId, $operation);
        }
        // Always in the same order, so two sets that share parts wait for each other.
        $partIds = array_map(strval(...), array_keys($sets[$itemId]));
        sort($partIds);

        return $this->together($partIds, [], fn (array $counts): mixed => $operation($this->sets->enoughFor($sets, $counts)[$itemId] ?? null));
    }

    /**
     * @template T
     *
     * @param list<string>                    $partIds   that still have to be held
     * @param array<string, int>              $counts    of the parts held already
     * @param callable(array<string, int>): T $operation
     *
     * @return T
     */
    private function together(array $partIds, array $counts, callable $operation): mixed
    {
        $partId = array_shift($partIds);
        if ($partId === null) {
            return $operation($counts);
        }

        return $this->stock->exclusively($partId, fn (?int $onHand): mixed => $this->together($partIds, $onHand === null ? $counts : [
            ...$counts,
            $partId => $onHand,
        ], $operation));
    }

    /**
     * @return array<string, int> units by item id; of what is no set, the item itself
     */
    private function partsOf(string $itemId): array
    {
        return $this->sets->of([$itemId])[$itemId] ?? [
            $itemId => 1,
        ];
    }
}
