<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * What a customer can still do with an order they placed.
 *
 * @api
 *
 * @use-only
 */
interface OrderAftercareInterface
{
    /**
     * Null when nothing of it is for sale any more.
     */
    public function orderAgain(OrderInterface $order, string $locale): ?OrderAgain;

    /**
     * Where they withdraw from it; null when they cannot do so online.
     */
    public function withdrawalUrl(OrderInterface $order, string $locale): ?string;

    /**
     * Where they say what they think of the products; null while they do not have them, and once they did.
     */
    public function reviewUrl(OrderInterface $order, string $locale): ?string;

    /**
     * Where they download what they bought; null when there is nothing to download, or it is not paid.
     */
    public function downloadsUrl(OrderInterface $order, string $locale): ?string;

    /**
     * What other parts add, such as sending something back.
     *
     * @return list<OrderLink>
     */
    public function links(OrderInterface $order, string $locale): array;
}
