<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductOfferInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Website\Offer;
use Yiggle\Hive\Shop\Application\Website\Offers;

/**
 * The price on the catalogue's cards and product pages, and in the offer search engines read.
 *
 * @internal
 */
final readonly class ProductPrices implements ProductDisplayInterface, ProductOfferInterface
{
    private const string TEMPLATE = '@YiggleHive/catalog/_price.html.twig';

    public function __construct(
        private Offers $offers,
        private Prices $prices,
        private ShownTax $tax,
        private Environment $twig,
        #[Autowire(param: 'yiggle_hive.shop.lowest_price_days')]
        private int $lowestPriceDays,
    ) {
    }

    #[\Override]
    public function cards(array $products): array
    {
        $offers = $this->offers->ofAll($products);
        $html = [];
        foreach ($products as $product) {
            if (isset($offers[$product->id()])) {
                $html[$product->id()] = $this->render($offers[$product->id()], $product->locale, false);
            }
        }

        return $html;
    }

    #[\Override]
    public function page(ProductView $product, ?ProductView $variant): string
    {
        $offer = $this->offers->of($product, $variant);

        return $offer === null ? '' : $this->render($offer, $product->locale, true);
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
            'priceValidUntil' => self::lastDay($offer->until)->format('Y-m-d'),
        ]);
    }

    private function render(Offer $offer, string $locale, bool $page): string
    {
        return $this->twig->render(self::TEMPLATE, [
            'offer' => $offer,
            'locale' => $locale,
            'days' => $this->lowestPriceDays,
            'tax' => $page ? $this->tax->shown() : null,
            'until' => $offer->until === null ? null : \IntlDateFormatter::formatObject(self::lastDay($offer->until), [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale),
        ]);
    }

    /**
     * A sale until midnight ends the day before.
     */
    private static function lastDay(\DateTimeImmutable $end): \DateTimeImmutable
    {
        return $end->modify('-1 second');
    }
}
