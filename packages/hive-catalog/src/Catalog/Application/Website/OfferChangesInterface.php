<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * Tell it when something shown with a product but kept elsewhere changed, such as its price or how many are left. Its
 * cached pages go and its search document is written again.
 *
 * @api
 *
 * @use-only
 */
interface OfferChangesInterface
{
    public function changed(string $productId): void;

    /**
     * Many at once, such as after a price for everything.
     *
     * @param list<string> $productIds
     */
    public function allChanged(array $productIds): void;
}
