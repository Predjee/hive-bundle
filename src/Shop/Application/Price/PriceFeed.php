<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Yiggle\Hive\Catalog\Application\Feed\FedItem;
use Yiggle\Hive\Catalog\Application\Feed\FeedReport;
use Yiggle\Hive\Catalog\Application\Feed\ItemFeedsInterface;

/**
 * @internal
 */
final readonly class PriceFeed implements PriceFeedInterface
{
    public function __construct(
        private ItemFeedsInterface $feeds,
        private Prices $prices,
    ) {
    }

    #[\Override]
    public function reprice(string $source, iterable $prices): FeedReport
    {
        return $this->feeds->run($source, Prices::FIELD, $prices, fn (FedItem $item, ?int $minor): bool => $this->prices->follow($item->productId, $item->itemId, $minor));
    }

    #[\Override]
    public function release(string $source): int
    {
        return $this->feeds->release($source, Prices::FIELD);
    }
}
