<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * @internal
 */
interface DoorSaleRepositoryInterface
{
    public function find(string $id): ?DoorSale;

    /**
     * @return list<DoorSale> the newest first, also those that were taken back
     */
    public function ofOccasion(Occasion $occasion, ?\DateTimeImmutable $since = null): array;

    public function add(DoorSale $sale): void;
}
