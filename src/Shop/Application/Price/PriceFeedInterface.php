<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Yiggle\Hive\Catalog\Application\Feed\FeedReport;

/**
 * Keeps the shop's prices equal to those of another system. They are prices of this shop: shown, filtered, sold and
 * remembered for the lowest price of the last 30 days like any other.
 *
 * @api
 *
 * @use-only
 */
interface PriceFeedInterface
{
    /**
     * @param string                    $source the system's name as editors know it, always the same
     * @param iterable<string, int|null> $prices in cents by article number, in the shop's currency and with or without VAT as
     *                                           the shop settings say; null takes the item's own price away
     */
    public function reprice(string $source, iterable $prices): FeedReport;

    /**
     * Gives the prices back to the editors, for when the system goes. The prices stay.
     *
     * @return int how many items
     */
    public function release(string $source): int;
}
