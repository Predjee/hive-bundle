<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Another system that is told about every order, such as the back office of a webshop, an ERP or a till. It is told in the
 * background: once an order is placed to be paid later or paid online, and again when it is paid, cancelled, refunded
 * or charged back. Several can be connected and each is told. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface ConnectedOrdersInterface
{
    public const string TAG = 'yiggle_hive.connected_orders';

    /**
     * Stored with the orders it was told about, so it never changes: at most 64 characters, such as `woocommerce`.
     */
    public function key(): string;

    /**
     * What editors call the system.
     */
    public function name(): string;

    /**
     * Makes the order there, or brings it up to date. An order can come twice: when the answer to an earlier call got lost,
     * there is no reference while the order exists. Look it up by its id first, so it is never made twice.
     *
     * Any exception but `OrderRefused` counts as no answer: the order comes again later.
     *
     * @param string|null $reference what an earlier reply named the order, null when none arrived
     *
     * @throws OrderRefused
     */
    public function tell(OutgoingOrder $order, ?string $reference): OrderReply;
}
