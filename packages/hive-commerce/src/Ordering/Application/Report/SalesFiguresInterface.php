<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * What was sold and paid back, from the orders as they are stored.
 *
 * @phpstan-type SoldRate array{currency: string, jurisdiction: ?string, scheme: ?TaxScheme, ratePpm: ?int, net: int, tax: int, gross: int}
 * @phpstan-type SoldForm array{currency: string, id: string, title: string, orders: int, gross: int}
 * @phpstan-type TakenBack array{currency: string, orders: int, gross: int}
 *
 * @internal
 */
interface SalesFiguresInterface
{
    /**
     * @return list<SoldRate>
     */
    public function byRate(SalesQuestion $question): array;

    /**
     * @return list<SoldForm> the most first
     */
    public function byForm(SalesQuestion $question): array;

    /**
     * Orders the bank took the money of back in the period, whatever day they count on.
     *
     * @return list<TakenBack>
     */
    public function chargedBack(SalesQuestion $question): array;

    /**
     * Refunds of what was sold that reached the customer in the period; an extra payment sent back was never a sale.
     *
     * @return list<RefundInterface> oldest first, with their orders
     */
    public function refunds(SalesQuestion $question): array;

    /**
     * @return iterable<OrderInterface> oldest first
     */
    public function orders(SalesQuestion $question): iterable;
}
