<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductOfferInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Promotion\Promotions;
use Yiggle\Hive\Shop\Application\Website\Offers;

/**
 * The price on the catalogue's cards and product pages, and in the offer search engines read.
 *
 * @internal
 */
final readonly class ProductPrices implements ProductDisplayInterface, ProductOfferInterface
{
    public function __construct(
        private Offers $offers,
        private Prices $prices,
        private Agreements $agreements,
        private Promotions $promotions,
        private PriceMarkup $markup,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function cards(array $products): array
    {
        $offers = $this->offers->ofAll($products);
        $promotions = $offers === [] || $products === [] ? [] : $this->promotions->namesForEverybody(array_map(strval(...), array_keys($offers)), $products[array_key_first($products)]->locale);
        $asks = $offers !== [] && $this->differPerVisitor();
        $html = [];
        foreach ($products as $product) {
            if (isset($offers[$product->id()])) {
                $html[$product->id()] = $this->markup->of($offers[$product->id()], $product, null, new PriceLook(false, asks: $asks, promotions: $promotions[$product->id()] ?? []));
            }
        }

        return $html;
    }

    #[\Override]
    public function page(ProductView $product, ?ProductView $variant): string
    {
        $offer = $this->offers->of($product, $variant);

        return $offer === null ? '' : $this->markup->of($offer, $product, $variant, new PriceLook(true, asks: $this->differPerVisitor(), promotions: $this->promotions->namesForEverybody([$product->id()], $product->locale)[$product->id()] ?? []));
    }

    #[\Override]
    public function offer(ProductView $product, ProductView $shown): array
    {
        $offer = $this->offers->of($product, $shown->isVariant() ? $shown : null);
        if ($offer === null) {
            return [];
        }
        $price = $this->prices->currency->toDecimal($offer->price->minor);

        return ($offer->from ? [
            '@type' => 'AggregateOffer',
            'lowPrice' => $price,
        ] : [
            'price' => $price,
        ]) + [
            'priceCurrency' => $offer->price->currency,
        ] + ($offer->until === null ? [] : [
            'priceValidUntil' => $this->clock->lastDayBefore($offer->until)->format('Y-m-d'),
        ]);
    }

    private function differPerVisitor(): bool
    {
        return $this->agreements->differPerVisitor() || $this->promotions->differPerVisitor();
    }
}
