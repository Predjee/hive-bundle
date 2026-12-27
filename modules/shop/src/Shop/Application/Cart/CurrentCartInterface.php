<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

/**
 * The cart of the visitor whose request this is.
 *
 * @internal
 */
interface CurrentCartInterface
{
    /**
     * Null without one, and outside a request.
     */
    public function token(): ?string;

    /**
     * The language the visitor shops in, which the checkout form need not have. Null when nothing tells.
     */
    public function locale(): ?string;
}
