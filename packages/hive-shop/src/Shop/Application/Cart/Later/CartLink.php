<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart\Later;

use Yiggle\Hive\Shop\Application\Website\SignedPathsInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * A link that puts what is in a cart in the cart of whoever opens it.
 *
 * @internal
 */
final readonly class CartLink
{
    public const string ROUTE = 'hive_shop_cart_open';

    public const int DAYS = 30;

    public function __construct(
        private SignedPathsInterface $paths,
    ) {
    }

    /**
     * @param string $site scheme and host
     */
    public function to(Cart $cart, string $site, string $locale): string
    {
        return $site . $this->paths->path(self::ROUTE, [
            '_locale' => $locale,
            'id' => $cart->getId(),
        ], self::DAYS);
    }

    /**
     * @param string $address path and query, as it was asked for
     */
    public function isOurs(string $address): bool
    {
        return $this->paths->isOurs($address);
    }
}
