<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * Moves an order on, as *Mark as sent* does: for a warehouse, a carrier or another shop that sends the goods.
 *
 * @api
 *
 * @use-only
 */
interface OrderHandlingInterface
{
    /**
     * Reporting the same state twice does nothing the second time.
     *
     * @param string      $orderId      find it with `OrdersElsewhereInterface` when you only know the other system's number
     * @param string|null $trackingUrl  where the customer follows the parcel, only with `Sent`
     * @param bool        $tellCustomer mails the customer when it is sent or ready
     *
     * @return bool whether the order moved
     *
     * @throws \DomainException when it cannot: there is nothing to send, it was cancelled, or the link is no web address. The
     *                          message is an `admin` translation key
     */
    public function move(string $orderId, FulfilmentState $state, ?string $trackingUrl = null, bool $tellCustomer = true): bool;

    /**
     * One parcel of an order of which the rest follows; with the last units the order is sent.
     *
     * @param array<string, int> $units by article number
     *
     * @throws \DomainException when it cannot, as with `move()`, or when nothing of it still has to go
     */
    public function sendPart(string $orderId, array $units, ?string $trackingUrl = null, bool $tellCustomer = true): void;

    /**
     * One parcel with what `OrdersToSendInterface` says is left. With nothing left, or when the rest does not follow, the order is sent.
     *
     * @param array<int, int> $units by the id of the line
     *
     * @throws \DomainException as with `sendPart()`
     */
    public function sendGoods(string $orderId, array $units, bool $restFollows = true, ?string $trackingUrl = null, bool $tellCustomer = true): void;
}
