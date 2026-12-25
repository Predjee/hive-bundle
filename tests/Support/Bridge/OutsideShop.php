<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * A shop outside the site: its prices on the catalogue's cards and pages, and a button that orders there. The cart,
 * the discount codes, the checkout and the order are that shop's own. Like a bridge in a package of its own, it uses
 * public types only.
 */
final readonly class OutsideShop implements ProductDisplayInterface
{
    public function __construct(
        private OutsideShopApi $api,
    ) {
    }

    #[\Override]
    public function cards(array $products): array
    {
        $html = [];
        foreach ($products as $product) {
            $cents = $this->api->cents($product);
            if ($cents !== []) {
                $html[$product->id()] = '<p class="outside-price">' . self::euros(min($cents)) . '</p>';
            }
        }

        return $html;
    }

    #[\Override]
    public function page(ProductView $product, ?ProductView $variant): string
    {
        $offer = $this->api->offer(($variant ?? $product)->sku());

        return $offer === null ? '' : \sprintf('<p class="outside-price">%s</p><a class="outside-order" href="%s">Order</a>', self::euros($offer['cents']), htmlspecialchars($offer['url']));
    }

    #[\Override]
    public function offer(ProductView $product, ProductView $shown): array
    {
        $offer = $this->api->offer($shown->sku());

        return $offer === null ? [] : [
            'price' => number_format($offer['cents'] / 100, 2, '.', ''),
            'priceCurrency' => 'EUR',
        ];
    }

    private static function euros(int $cents): string
    {
        return '€' . number_format($cents / 100, 2);
    }
}
