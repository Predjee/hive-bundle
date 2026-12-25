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
}
