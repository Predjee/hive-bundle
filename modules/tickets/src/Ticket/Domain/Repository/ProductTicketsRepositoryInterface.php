<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\ProductTickets;

/**
 * @internal
 */
interface ProductTicketsRepositoryInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, Kind> by item, of those that are tickets
     */
    public function kindsOf(array $itemIds): array;

    /**
     * @return list<ProductTickets>
     */
    public function ofOccasion(Occasion $occasion): array;

    /**
     * The items of this kind from now on. One item is a ticket of one kind.
     *
     * @param list<string> $itemIds
     */
    public function sellAs(Kind $kind, array $itemIds): void;
}
