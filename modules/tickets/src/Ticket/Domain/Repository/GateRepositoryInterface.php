<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\GatePhone;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * Doors and the phones at them.
 *
 * @internal
 */
interface GateRepositoryInterface
{
    public function find(string $id): ?Gate;

    /**
     * @return list<Gate> the first one first
     */
    public function ofOccasion(Occasion $occasion): array;

    /**
     * The phone at a door that has a token.
     */
    public function phone(string $gateId, string $tokenHash): ?GatePhone;

    /**
     * Stored with the next flush.
     */
    public function add(Gate|GatePhone $record): void;

    public function remove(Gate|GatePhone $record): void;

    public function flush(): void;
}
