<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Lock\LockFactory;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;

/**
 * The stock of everything: the catalogue's own count, and for items it does not count that of a connected system. A
 * system that does not answer never empties a page; when an order asks, its items cannot be ordered until it does.
 *
 * @internal
 */
final readonly class StockProxy implements StockInterface
{
    private const string LOCK = 'yiggle_hive.stock.';

    /**
     * @param iterable<ConnectedStockInterface> $connected
     */
    public function __construct(
        private CatalogStock $own,
        private ProductDirectoryInterface $directory,
        #[Autowire(service: 'lock.factory')]
        private LockFactory $locks,
        #[AutowireIterator(ConnectedStockInterface::class)]
        private iterable $connected = [],
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function hasConnections(): bool
    {
        foreach ($this->connected as $ignored) {
            return true;
        }

        return false;
    }

    #[\Override]
    public function onHand(string $itemId): ?int
    {
        return $this->onHandOf([$itemId])[$itemId] ?? null;
    }

    #[\Override]
    public function onHandOf(array $itemIds): array
    {
        $own = $this->own->onHandOf($itemIds);
        $asked = $this->hasConnections() ? $this->directory->skusOf(array_values(array_filter($itemIds, static fn (string $id): bool => ! isset($own[$id])))) : [];
        foreach ($this->connected as $stock) {
            if ($asked === []) {
                break;
            }
            $counts = $this->counts($stock, $asked);
            $own += $counts;
            $asked = array_diff_key($asked, $counts);
        }

        return $own;
    }

    #[\Override]
    public function take(string $itemId, int $quantity): void
    {
        $owner = $this->ownerOf($itemId);
        $owner === null ? $this->own->take($itemId, $quantity) : $owner->stock->take($owner->sku, max(0, $quantity));
    }

    #[\Override]
    public function putBack(string $itemId, int $quantity): void
    {
        $owner = $this->ownerOf($itemId);
        $owner === null ? $this->own->putBack($itemId, $quantity) : $owner->stock->putBack($owner->sku, max(0, $quantity));
    }

    #[\Override]
    public function exclusively(string $itemId, callable $operation): mixed
    {
        if ($this->own->onHand($itemId) !== null || ! $this->hasConnections()) {
            return $this->own->exclusively($itemId, $operation);
        }
        $lock = $this->locks->createLock(self::LOCK . $itemId);
        $lock->acquire(true);
        try {
            // In the transaction every operation counts on, so what it stores goes back when it fails.
            return $this->own->exclusively($itemId, fn (): mixed => $operation($this->countForOrder($itemId)));
        } finally {
            $lock->release();
        }
    }

    /**
     * Nothing is left while the count is not known, so nobody orders what may be gone.
     */
    private function countForOrder(string $itemId): ?int
    {
        try {
            return $this->ownerOf($itemId)?->units;
        } catch (\Throwable $failure) {
            $this->failed($failure);

            return 0;
        }
    }

    /**
     * The connected system that counts the item; null when nobody does, or the catalogue itself.
     */
    private function ownerOf(string $itemId): ?ConnectedCount
    {
        if (! $this->hasConnections() || $this->own->onHand($itemId) !== null) {
            return null;
        }
        $sku = $this->directory->skusOf([$itemId])[$itemId] ?? null;

        return $sku === null ? null : $this->countOf($sku);
    }

    private function countOf(string $sku): ?ConnectedCount
    {
        foreach ($this->connected as $stock) {
            $units = $stock->countsOf([$sku])[$sku] ?? null;
            if ($units !== null) {
                return new ConnectedCount($stock, $sku, $units);
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $skus by item id
     *
     * @return array<string, int> by item id
     */
    private function counts(ConnectedStockInterface $stock, array $skus): array
    {
        try {
            $counts = $stock->countsOf(array_values($skus));
        } catch (\Throwable $failure) {
            $this->failed($failure);

            return [];
        }

        return array_map(static fn (string $sku): int => $counts[$sku], array_filter($skus, static fn (string $sku): bool => isset($counts[$sku])));
    }

    private function failed(\Throwable $failure): void
    {
        $this->logger?->error('A connected stock did not answer.', [
            'exception' => $failure,
        ]);
    }
}
