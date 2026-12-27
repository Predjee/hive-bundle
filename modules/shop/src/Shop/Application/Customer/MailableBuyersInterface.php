<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * Who may be reminded of what they left in their cart, or asked for a review. The account answers with contacts who agreed to mailings; alias it to a class of your own when
 * you keep that somewhere else.
 *
 * @api
 */
interface MailableBuyersInterface
{
    /**
     * Null for somebody who did not agree, or withdrew it.
     *
     * @param string $buyerId as `KnownBuyerInterface` gives it
     */
    public function find(string $buyerId): ?MailableBuyer;

    /**
     * The same, of who ordered with this address.
     */
    public function ofAddress(string $email): ?MailableBuyer;
}
