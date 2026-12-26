<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Feed;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Feed\FeedReport;
use Yiggle\Hive\Catalog\Application\Feed\StockFeedInterface;
use Yiggle\Hive\Shop\Application\Price\PriceFeedInterface;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;
use Yiggle\HiveWooCommerce\WooCommerce;

/**
 * Brings the numbers of WooCommerce into Hive.
 *
 * @internal
 */
final readonly class WooCommerceFeed
{
    public function __construct(
        private WooCommerceNumbers $numbers,
        private StockFeedInterface $stock,
        private PriceFeedInterface $prices,
        private ClockInterface $clock,
        private bool $readsStock,
        private bool $readsPrices,
    ) {
    }

    /**
     * @return array<string, FeedReport> by `stock` and `prices`, as far as WooCommerce has them
     *
     * @throws WooCommerceRefusal
     */
    public function run(): array
    {
        $before = $this->clock->now();

        return $this->take($this->numbers->all(), $before);
    }

    /**
     * @param array<string, mixed> $product as the API gave it
     * @param \DateTimeImmutable $before the moment before it was asked
     *
     * @throws WooCommerceRefusal
     */
    public function takeProduct(array $product, \DateTimeImmutable $before): void
    {
        $this->take($this->numbers->itemsOf($product), $before);
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return array<string, FeedReport>
     */
    private function take(array $items, \DateTimeImmutable $before): array
    {
        return ($this->readsStock ? [
            'stock' => $this->stock->recount(WooCommerce::NAME, WooCommerceNumbers::stock($items), $before),
        ] : []) + ($this->readsPrices ? [
            'prices' => $this->prices->reprice(WooCommerce::NAME, WooCommerceNumbers::prices($items)),
        ] : []);
    }
}
