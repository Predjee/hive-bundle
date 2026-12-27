<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Repository;

use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;

/**
 * @internal
 */
interface OrderHandoverRepositoryInterface
{
    /**
     * Stored when the order is.
     */
    public function add(OrderHandover $handover): void;

    /**
     * @param list<string> $systems those connected now
     *
     * @return list<OrderHandover> oldest first
     */
    public function due(array $systems, \DateTimeImmutable $now, ?string $orderId = null): array;

    /**
     * Keeps it from other workers until that moment. After a crash it is due again by itself.
     *
     * @return bool false when another worker has it
     */
    public function claim(OrderHandover $handover, \DateTimeImmutable $until): bool;

    public function save(OrderHandover $handover): void;

    public function remove(OrderHandover $handover): void;

    /**
     * Those that know the order are told again, although its state may be the same.
     */
    public function tellAgain(string $orderId): void;

    /**
     * @return list<OrderHandover>
     */
    public function ofOrder(string $orderId): array;

    /**
     * @return array<string, int> orders that need an editor, by system
     */
    public function countStuck(): array;

    /**
     * @return list<string> uuids of submissions
     */
    public function stuckSubmissionsOf(string $formUuid): array;
}
