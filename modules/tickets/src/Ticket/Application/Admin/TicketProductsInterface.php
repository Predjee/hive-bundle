<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * The products of the shop that are tickets, by article number.
 *
 * @internal
 */
interface TicketProductsInterface
{
    /**
     * @return array<string, list<string>> article numbers by kind
     */
    public function skus(Occasion $occasion): array;

    /**
     * @param list<string> $skus
     */
    public function sellAs(Kind $kind, array $skus): void;
}
