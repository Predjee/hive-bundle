<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\StockAlert;

/**
 * @internal
 */
interface StockAlertRepositoryInterface
{
    /**
     * Once per address and item, however often somebody asks.
     */
    public function add(StockAlert $alert): void;

    public function has(string $itemId): bool;

    /**
     * @return array<string, string> product id by item id, of everything somebody waits for
     */
    public function awaited(): array;

    /**
     * @return list<array{itemId: string, productId: string, people: int, since: \DateTimeImmutable}> what most people wait for first
     */
    public function wanted(): array;

    /**
     * @return list<StockAlert>
     */
    public function ofItem(string $itemId): array;

    public function remove(StockAlert $alert): void;

    /**
     * @param list<string> $emails
     *
     * @return list<StockAlert>
     */
    public function ofAddresses(array $emails): array;

    public function removeAskedBefore(\DateTimeImmutable $moment): int;
}
