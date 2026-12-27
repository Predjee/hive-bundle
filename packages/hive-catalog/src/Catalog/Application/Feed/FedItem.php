<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

/**
 * The product or variant an article number belongs to; the ids are the same for a product without variants.
 *
 * @api
 */
final readonly class FedItem
{
    public function __construct(
        public string $productId,
        public string $itemId,
        public string $articleNumber,
    ) {
    }
}
