# Another shop

> **Who is this for:** developers who sell with another shop, such as Sylius, and want its prices and buttons in the
> catalogue of this site.
> **What you will know:** which parts belong to the other shop, and the four services that connect it.

A shop is replaced as a whole ([ADR 060](../../adr/060-replace-whole-blocks-not-parts.md)): leave `shop.enabled` off. The
other shop owns the price, the cart, the discount codes, the checkout, the order and the stock, so an amount is worked out
in one place only. This site keeps the product pages, the search, the filters and the forms. Forms with payments keep
working, with the bundle's own discount codes.

| `@api` type | Gives |
|-------------|-------|
| `Catalog\Application\View\ProductDisplayInterface` | The price on cards and pages, the button to order, and the offer search engines read |
| `Catalog\Application\Search\CatalogNumberInterface` | Filtering and sorting on that price |
| `Catalog\Application\Stock\StockInterface` | *Available* and *Sold out* from the other shop's stock |
| `Catalog\Application\Website\OfferChangesInterface` | Refreshes a product's pages and search document when the price or stock changed there |

Products are matched by article number: `ProductView::sku()` gives it for a product and for each variant.

## The price and the button

```php
// src/Shop/SyliusPrices.php
<?php

declare(strict_types=1);

namespace App\Shop;

use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;

final readonly class SyliusPrices implements ProductDisplayInterface
{
    public function __construct(
        private SyliusOffers $offers,
    ) {
    }

    public function cards(array $products): array
    {
        $html = [];
        foreach ($products as $product) {
            $offer = $this->offers->of($product->sku());
            if ($offer !== null) {
                $html[$product->id()] = '<p class="price">' . $offer->price . '</p>';
            }
        }

        return $html;
    }

    public function page(ProductView $product, ?ProductView $variant): string
    {
        $offer = $this->offers->of(($variant ?? $product)->sku());

        return $offer === null ? '' : \sprintf('<p class="price">%s</p><a href="%s">Order</a>', $offer->price, htmlspecialchars($offer->url));
    }

    public function offer(ProductView $product, ProductView $shown): array
    {
        $offer = $this->offers->of($shown->sku());

        return $offer === null ? [] : ['price' => $offer->decimal, 'priceCurrency' => 'EUR'];
    }
}
```

`App\Shop\SyliusOffers` is your own class that asks the other shop and remembers the answers: a list asks for every
product on it. A class that implements the interface is found by itself. Give the filter on price a class of its own.

The pages are cached for every visitor, so show nothing that belongs to one: a cart, or a price for one customer, is the
other shop's own page or script.

## The stock

Point `StockInterface` to your own class. With the other shop selling, only `onHand()` and `onHandOf()` are asked, by the
item's id; `ProductDirectoryInterface::skusOf()` turns those into article numbers:

```yaml
# config/services.yaml
services:
    Yiggle\Hive\Catalog\Application\Stock\StockInterface: '@App\Shop\SyliusStock'
```

Then take the stock fields and bulk changes away from the editors, as nobody reads them any more:

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
    catalog:
        count_stock: false
```

## When something changes there

Let the other shop call a webhook of yours, and pass it on with the product's id, which
`Catalog\Application\Product\ProductDirectoryInterface` finds for a variant:

```php
$this->offerChanges->changed($productId);
```

## Offer it in the installer

A bridge you share between sites can be one of the answers of `bin/console yiggle:hive:install`. Implement
`Shared\Application\Install\InstallChoiceInterface` (`@api`): which question it answers (`InstallBlock::Shop`, or
`InstallBlock::Pim` for a PIM), its name, the configuration it needs, such as `catalog.count_stock: false`, and what is left to
do by hand. The class is found by itself, and `--shop=<key>` chooses it without a question.

## Check your site's templates

`hive_cart_link()` and `hive_withdrawal_link()` belong to the bundle's own shop and do not exist without it. Link to the
other shop's cart instead.

## Test it

`tests/Support/Bridge/OutsideShop.php` in the bundle is a small shop of this kind; its test asks a product page and a list
for the price, the button and *Sold out*.
