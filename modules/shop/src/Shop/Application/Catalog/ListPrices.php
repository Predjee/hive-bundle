<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Catalog;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListPricesInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Application\Website\Offer;
use Yiggle\Hive\Shop\Application\Website\Offers;

/**
 * The price a visitor sees, so the list and the website never say something else.
 *
 * @internal
 */
final readonly class ListPrices implements ProductListPricesInterface
{
    public function __construct(
        private Offers $offers,
        private ProductViewsInterface $products,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function prices(array $productIds, string $locale, string $adminLocale): array
    {
        return array_map(function (Offer $offer) use ($adminLocale): string {
            $price = $this->money->format($offer->price->minor, $offer->price->currency, $adminLocale);

            return $offer->from ? $this->translator->trans('yiggle_hive.shop.price.from', [
                '{price}' => $price,
            ], 'admin', $adminLocale) : $price;
        }, $this->offers->ofAll(array_values($this->products->ofProducts($productIds, $locale))));
    }
}
