<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Website\Offer;
use Yiggle\Hive\Shop\Application\Website\Offers;

/**
 * The price on the catalogue's cards and product pages, and in the offer search engines read.
 *
 * @internal
 */
final readonly class ProductPrices implements ProductDisplayInterface
{
    private const string TEMPLATE = '@YiggleHive/shop/_price.html.twig';

    public function __construct(
        private Offers $offers,
        private Prices $prices,
        private ShopSettingsRepositoryInterface $settings,
        private Environment $twig,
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
        ];
    }

    private function render(Offer $offer, string $locale, bool $page): string
    {
        return $this->twig->render(self::TEMPLATE, [
            'offer' => $offer,
            'locale' => $locale,
            'tax' => $page ? $this->tax() : null,
        ]);
    }

    /**
     * Consumers read prices with VAT; only a shop that sells to businesses alone shows them without. Null for a seller
     * who charges no VAT.
     */
    private function tax(): ?string
    {
        $tax = $this->settings->find()?->tax();
        if ($tax !== null && ! $tax->chargesTax()) {
            return null;
        }

        return $tax?->buyers() === Buyers::Businesses ? 'excluded' : 'included';
    }
}
