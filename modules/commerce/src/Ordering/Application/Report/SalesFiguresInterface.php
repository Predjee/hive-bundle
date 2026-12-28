<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * What was sold and paid back, from the orders as they are stored.
 *
 * @phpstan-type SoldRate array{currency: string, jurisdiction: ?string, scheme: ?TaxScheme, ratePpm: ?int, net: int, tax: int, gross: int}
 * @phpstan-type SoldForm array{currency: string, id: string, title: string, orders: int, gross: int}
 * @phpstan-type SoldBy array{currency: string, method: OrderPaymentMethod, gross: int, online: int}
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
     * How the orders were paid. What of an online order did not come in online was paid with money from before, such as a gift card.
     *
     * @return list<SoldBy>
     */
    public function byMethod(SalesQuestion $question): array;

    /**
     * Orders to pay by transfer or by hand that were cancelled in the period without money. They counted on the day they were placed, so what was reported of
     * that day stays as it was. None when an order counts on the day it is paid.
     *
     * @return list<OrderInterface> oldest first
     */
    public function cancelled(SalesQuestion $question): array;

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
