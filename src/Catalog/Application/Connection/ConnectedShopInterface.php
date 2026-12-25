<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * Another shop that sells products of this catalogue. The bundle's own shop always comes first: only products it does not
 * sell are asked here. Several can be connected; the first with an offer for a product sells it, in the order of the
 * services' priority. Give the offer and the bundle shows it on cards, pages, filters and to search engines; the cart and the
 * order are that shop's. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface ConnectedShopInterface
{
    public const string TAG = 'yiggle_hive.connected_shop';

    /**
     * Asked for a whole list at once. `ProductView::items()` gives what is sold of a product: itself, or its variants.
     *
     * @param list<ProductView> $products
     *
     * @return array<string, ConnectedOffer> by `ProductView::itemId()`; what this shop does not sell is left out
     */
    public function offers(array $products): array;
}
