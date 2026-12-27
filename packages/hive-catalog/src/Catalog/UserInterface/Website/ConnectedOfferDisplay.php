<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Website;

use Twig\Environment;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffer;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffersInterface;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductOfferInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * The price and the order button of a connected shop, looking like those of the bundle's own.
 *
 * @internal
 */
final readonly class ConnectedOfferDisplay implements ProductDisplayInterface, ProductOfferInterface
{
    private const string PRICE = '@YiggleHive/catalog/_price.html.twig';

    private const string ORDER = '@YiggleHive/catalog/_connected_order.html.twig';

    public function __construct(
        private ConnectedOffersInterface $offers,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function cards(array $products): array
    {
        $html = [];
        foreach ($this->offers->of($products) as $productId => $offers) {
            $html[$productId] = $this->price($offers, $products[0]->locale);
        }

        return $html;
    }

    #[\Override]
    public function page(ProductView $product, ?ProductView $variant): string
    {
        $offers = $this->shown($product, $variant);
        if ($offers === []) {
            return '';
        }

        return $this->price($offers, $product->locale) . $this->twig->render(self::ORDER, [
            'product' => $product,
            'offer' => $variant === null && $product->identity->axes !== [] ? null : reset($offers),
            'available' => ($variant ?? $product)->isAvailable(),
        ]);
    }

    #[\Override]
    public function offer(ProductView $product, ProductView $shown): array
    {
        $offers = $this->shown($product, $shown->isVariant() ? $shown : null);
        if ($offers === []) {
            return [];
        }
        $lowest = self::lowest($offers);

        return [
            ...(self::differ($offers) ? [
                '@type' => 'AggregateOffer',
                'lowPrice' => Currency::of($lowest->price->currency)->toDecimal($lowest->price->minor),
            ] : [
                'price' => Currency::of($lowest->price->currency)->toDecimal($lowest->price->minor),
            ]),
            'priceCurrency' => $lowest->price->currency,
        ];
    }

    /**
     * @return array<string, ConnectedOffer> of the variant the visitor chose, else of the whole product
     */
    private function shown(ProductView $product, ?ProductView $variant): array
    {
        $offers = $this->offers->of([$product])[$product->id()] ?? [];

        return $variant === null ? $offers : array_intersect_key($offers, [
            $variant->itemId() => true,
        ]);
    }

    /**
     * @param non-empty-array<string, ConnectedOffer> $offers
     */
    private function price(array $offers, string $locale): string
    {
        $lowest = self::lowest($offers);

        return $this->twig->render(self::PRICE, [
            'offer' => [
                'price' => $lowest->price,
                'from' => self::differ($offers),
                'before' => $lowest->before,
            ],
            'locale' => $locale,
            'tax' => null,
        ]);
    }

    /**
     * @param non-empty-array<string, ConnectedOffer> $offers
     */
    private static function lowest(array $offers): ConnectedOffer
    {
        usort($offers, static fn (ConnectedOffer $one, ConnectedOffer $other): int => $one->price->minor <=> $other->price->minor);

        return $offers[0];
    }

    /**
     * @param array<string, ConnectedOffer> $offers
     */
    private static function differ(array $offers): bool
    {
        return \count(array_unique(array_map(static fn (ConnectedOffer $offer): int => $offer->price->minor, $offers))) > 1;
    }
}
