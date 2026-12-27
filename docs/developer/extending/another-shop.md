# Connecting another shop or stock

> **Who is this for:** developers whose site also sells through another shop, or counts stock in an ERP or till.
> **What you will know:** the one class each of them needs, and who answers when several do.

Hive always comes first. A connected system is asked only about what Hive leaves open, so you can connect one, several or none
([ADR 064](../../adr/064-ask-hive-first-then-what-is-connected.md)). It works with any system that has an API; the names below
are examples.

| You have | Implement (`@api`) | Asked about |
|----------|--------------------|-------------|
| Another shop: Sylius, a ticket shop, a marketplace | `Catalog\Application\Connection\ConnectedShopInterface` | Products without a price in the bundle's shop, or all of them with that shop off |
| Stock elsewhere: an ERP, a till, a warehouse | `Catalog\Application\Connection\ConnectedStockInterface` | Items the catalogue does not count |

A class that implements one is found by itself. To sell here while the other system keeps
orders, stock and prices, see [Orders, stock and prices of another system](orders-elsewhere.md). With several, the first that knows a product keeps it; set the order with
`#[AsTaggedItem(priority: 10)]`, highest first.

```mermaid
flowchart TD
    Ask([What does it cost? Is it there?]) --> Own{"Does Hive know?"}
    Own -->|Yes| Hive["Hive answers"]
    Own -->|No| One{"The first connected system<br/>that knows it?"}
    One -->|Found| Other["Its answer, in the look<br/>of your site"]
    One -->|Nobody| None["Shown, not for sale"]
```

## Another shop

```php
// src/Shop/SyliusShop.php
<?php

declare(strict_types=1);

namespace App\Shop;

use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffer;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedShopInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

final readonly class SyliusShop implements ConnectedShopInterface
{
    public function __construct(
        private SyliusPrices $prices,
    ) {
    }

    public function offers(array $products): array
    {
        $offers = [];
        foreach ($products as $product) {
            foreach ($product->items() as $item) {
                $price = $this->prices->of($item->sku());
                if ($price !== null) {
                    $offers[$item->itemId()] = new ConnectedOffer(new Money($price->cents, 'EUR'), $price->url);
                }
            }
        }

        return $offers;
    }
}
```

`App\Shop\SyliusPrices` is your own class that reads the other shop. Let it remember the answers: a list asks for every product on
it, and building the search index asks for all of them.

That is all. Hive shows the price on cards and pages with your site's
[templates](templates.md), an *Order* button to the address you gave, a price filter with sorting, and the offer for search
engines. The cart, the discount codes, the checkout and the order are the other shop's own, so an amount is worked out in one
place only.

After you add or remove a connected shop, build the search index again:
`bin/console cmsig:seal:reindex --index=hive_catalog --drop`.

### Sell only there

Leave `shop.enabled` off, or `shop.selling` when orders of the bundle's shop still have to be handled
([Moving](switching.md)). `hive_cart_link()` and `hive_withdrawal_link()` belong to the bundle's own shop and do not exist when it is
off; link to the other shop's cart instead.

### Sell here and there

A product with a price in the bundle's shop is sold here. Take the price away, and the first connected shop with an offer sells
it. A visitor who buys from both has two carts, so keep that for things people buy apart, such as tickets beside books.

### Show something else

To add more than a price and a button, such as a rating, implement `Catalog\Application\View\ProductDisplayInterface`
([Property types](property-types.md#show-it-on-the-website)). The pages are cached for every visitor: show nothing that belongs to
one.

## The stock

```php
// src/Stock/ErpStock.php
<?php

declare(strict_types=1);

namespace App\Stock;

use Yiggle\Hive\Catalog\Application\Connection\ConnectedStockInterface;

final readonly class ErpStock implements ConnectedStockInterface
{
    public function __construct(
        private ErpClient $erp,
    ) {
    }

    public function countsOf(array $skus): array
    {
        return $this->erp->counts($skus);
    }

    public function take(string $sku, int $quantity): void
    {
        $this->erp->move($sku, -$quantity);
    }

    public function putBack(string $sku, int $quantity): void
    {
        $this->erp->move($sku, $quantity);
    }
}
```

- An item with a number in *In stock* is counted by the catalogue. Leave the field empty, and the connected system counts it.
- The bundle's shop sells it like any other: units are held while someone pays, taken with `take()` once it is paid and given back
  with `putBack()`.
- Throw `Catalog\Domain\Model\NotEnoughStock` from `take()` when too few are left.

When everything is counted there, take the fields and bulk changes away from the editors:

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
    catalog:
        count_stock: false
```

## When that system does not answer

| Where | What happens |
|-------|--------------|
| A page or list | It shows without that system's price, and its items as available. The log says why. |
| An order in the bundle's shop | Its items count as sold out until it answers again. |

Give your client a short timeout, such as two seconds: a page waits for it.

## When something changes there

Let the other system call a webhook of yours, and pass it on, so the cached page and the search index follow:

```php
$this->offerChanges->changed($productId);
```

`Catalog\Application\Website\OfferChangesInterface` does that. `Catalog\Application\Product\ProductDirectoryInterface` finds the
product of a variant.

## Offer it in the installer

A bridge you share between sites can be in the list of `bin/console yiggle:hive:install`. Implement
`Shared\Application\Install\InstallChoiceInterface` (`@api`): what it takes the place of (`InstallBlock::Shop`, or
`InstallBlock::Pim` for a PIM), its name, the configuration it needs, such as `catalog.count_stock: false`, and what is left to
do by hand. The class is found by itself, and `--modules=catalog,<key>` chooses it without a question.

## Take it over completely

`StockInterface` can still be replaced by alias, when your own class has to decide for every item. Hive is then not asked at all.

## Test it

`tests/Support/Bridge` in the bundle holds a small shop and a small stock of this kind. Its tests cover who comes first, an order
sold from the connected stock, and both of them down.
