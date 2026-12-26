<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart\Later;

use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * A link that puts what is in a cart in the cart of whoever opens it. Signed, so nobody opens another by trying ids.
 *
 * @internal
 */
interface CartLinkInterface
{
    public const string ROUTE = 'hive_shop_cart_open';

    public const int DAYS = 30;

    /**
     * @param string $site scheme and host
     */
    public function to(Cart $cart, string $site, string $locale): string;

    /**
     * @param string $address path and query, as it was asked for
     */
    public function isOurs(string $address): bool;
}
