<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

/**
 * What came of adding an item to the cart.
 *
 * @internal
 */
enum AddedToCart: string
{
    case Added = 'added';

    /**
     * Fewer units than asked, because no more are left.
     */
    case Fewer = 'fewer';

    case Unavailable = 'unavailable';

    case Full = 'full';
}
