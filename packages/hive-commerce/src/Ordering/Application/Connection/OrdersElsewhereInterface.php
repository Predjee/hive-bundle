<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

/**
 * What this site knows about its orders in another system.
 *
 * @api
 *
 * @use-only
 */
interface OrdersElsewhereInterface
{
    /**
     * For a bridge that hears something about an order from the other system, such as in a webhook.
     *
     * @param string $system    the name of its `ConnectedOrdersInterface`
     * @param string $reference what its reply called the order
     */
    public function orderIdOf(string $system, string $reference): ?string;

    /**
     * Orders that did not arrive in a system and need an editor.
     *
     * @return list<string> order ids
     */
    public function stuckOrderIds(): array;

    /**
     * Units that are sold here while the system did not know so at that moment, so a stock it counted then is too high.
     *
     * @param list<string> $articleNumbers
     *
     * @return array<string, int> by article number
     */
    public function unitsUnknownTo(string $system, array $articleNumbers, \DateTimeImmutable $at): array;
}
