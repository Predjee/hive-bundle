<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Where orders to pick come from. Our own shop is one; implement it for another shop, a marketplace or an ERP. Several can be
 * there at once.
 *
 * @api
 */
#[AutoconfigureTag]
interface OrdersToPickInterface
{
    /**
     * Tells its orders from those of others. It never changes: rounds remember it.
     */
    public function key(): string;

    /**
     * Orders that may go out now, the oldest first.
     *
     * @return list<OrderToPick>
     *
     * @throws OrdersOutOfReach
     */
    public function waiting(int $limit): array;

    /**
     * @param list<string> $orderIds its own
     *
     * @return array<int|string, OrderToPick> by id; one that is sent or cancelled in the meantime is left out
     *
     * @throws OrdersOutOfReach
     */
    public function ofOrders(array $orderIds): array;

    /**
     * The box is packed and goes out, or stands ready for who collects it.
     *
     * @throws \DomainException when it cannot go; the order stays in its round. The message is an `admin` translation key or a
     *                          sentence
     */
    public function send(string $orderId, PackedBox $box): void;
}
