<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Application\Website\Offer;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\OwnPricesController;

/**
 * A price as visitors read it. Pages are kept for everybody, so while some pay another price the browser asks for the visitor's own.
 *
 * @internal
 */
final readonly class PriceMarkup
{
    private const string TEMPLATE = '@YiggleHive/catalog/_price.html.twig';

    public function __construct(
        private CartUrls $urls,
        private ShownTax $tax,
        private Environment $twig,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.shop.lowest_price_days')]
        private int $lowestPriceDays,
    ) {
    }

    public function of(Offer $offer, ProductView $product, ?ProductView $variant, PriceLook $look): string
    {
        $url = $look->asks ? $this->urls->to($product->locale, OwnPricesController::ROUTE) : null;

        return $this->twig->render(self::TEMPLATE, [
            'offer' => $offer,
            'instead' => $look->instead ?? $offer->before,
            'locale' => $product->locale,
            'days' => $this->lowestPriceDays,
            'tax' => $look->page ? $this->tax->shown() : null,
            'until' => $offer->until === null ? null : SiteClock::dayText($this->clock->lastDayBefore($offer->until), $product->locale),
            'steps' => $look->page ? $offer->steps : [],
            'promotions' => $look->promotions,
            'own' => $look->own,
            'ask' => $url === null ? null : [
                'url' => $url,
                'key' => new PriceQuestion($product->id(), $variant?->identity->variantId, $look->page)->key(),
            ],
        ]);
    }
}
