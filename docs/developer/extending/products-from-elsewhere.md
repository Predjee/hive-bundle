# Products from another system

> **Who is this for:** developers who keep products in a PIM or ERP and show or sell them with Yiggle Hive.
> **What you will know:** how to bring them in, who may change what afterwards, and what happens when one disappears.

The catalogue keeps a copy, so pages, search, filters and the shop work as with products made here and do not wait for
the other system ([ADR 060](../../adr/060-replace-whole-blocks-not-parts.md)).

| `@api` type | Role |
|-------------|------|
| `Catalog\Application\Sync\ProductSyncInterface` | `sync()` makes and changes products, `switchOffMissing()` and `switchOff()` switch off what is gone, `release()` gives everything to the editors. |
| `Catalog\Application\Sync\IncomingProduct` | One product: its product type, itself, its categories and variants. |
| `Catalog\Application\Sync\IncomingItem` | A product or variant: external id, article number, values, whether it is on. |
| `Catalog\Application\Sync\IncomingChoice` | A choice with labels, added to its property when it is new. |
| `Catalog\Application\Sync\SyncReport` | How many were made, changed and unchanged, and the reason for each one refused. |

```mermaid
flowchart LR
    PIM["Your PIM"] --> Run["Your command,<br/>every so often"]
    Run -->|IncomingProduct| Sync["ProductSyncInterface"]
    Sync --> Same{"Changed since<br/>last time?"}
    Same -->|No| Skip["Skipped"]
    Same -->|Yes| Write["Written, its fields read-only"]
    Write --> Site["Pages, search, shop"]
    Sync --> Report["SyncReport:<br/>made, changed, refused and why"]
    Run -->|switchOffMissing| Off["What is gone<br/>is switched off"]
```

## Before the first run

Make the product types, properties and categories under *Catalogue*, and give them the codes and external ids the other
system uses, or map them in your code. Choices of a property may come along with the products.

## A command that brings them in

```php
// src/Command/SyncProductsCommand.php
<?php

declare(strict_types=1);

namespace App\Command;

use App\Pim\PimClient;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Catalog\Application\Sync\IncomingChoice;
use Yiggle\Hive\Catalog\Application\Sync\IncomingItem;
use Yiggle\Hive\Catalog\Application\Sync\IncomingProduct;
use Yiggle\Hive\Catalog\Application\Sync\ProductSyncInterface;

#[AsCommand('app:sync-products')]
final readonly class SyncProductsCommand
{
    private const string SOURCE = 'Akeneo';

    public function __construct(
        private PimClient $pim,
        private ProductSyncInterface $products,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $startedAt = $this->clock->now();
        $report = $this->products->sync(self::SOURCE, $this->incoming());
        $this->products->switchOffMissing(self::SOURCE, $startedAt);

        foreach ($report->refused as $externalId => $reason) {
            $io->warning($externalId . ': ' . $reason);
        }
        $io->success(\sprintf('%d new, %d changed, %d unchanged.', $report->created, $report->changed, $report->unchanged));

        return Command::SUCCESS;
    }

    /**
     * @return iterable<IncomingProduct>
     */
    private function incoming(): iterable
    {
        foreach ($this->pim->shirts() as $shirt) {
            yield new IncomingProduct(
                't_shirt',
                new IncomingItem($shirt->id, sku: $shirt->code, values: [
                    'name' => ['en' => $shirt->nameEn, 'nl' => $shirt->nameNl],
                    'weight' => $shirt->grams,
                ]),
                categories: $shirt->categoryCodes,
                variants: array_map(static fn ($size): IncomingItem => new IncomingItem($size->id, sku: $size->code, values: [
                    'size' => new IncomingChoice($size->label, ['en' => $size->label]),
                ]), $shirt->sizes),
            );
        }
    }
}
```

`App\Pim\PimClient` is your own class that reads the other system. Run the command from cron, or call the service from a
message handler when that system sends a webhook. Every product is saved on its own and Doctrine lets go of it after, so
do not call it in the middle of other work with entities.

Call `switchOffMissing()` only when the whole run succeeded: a client that throws half-way stops the command before it.

## Often what changed, sometimes everything

| Run | How often | Calls |
|-----|-----------|-------|
| What changed since the last run | Every few minutes | `sync()` |
| Everything | Every night | `sync()`, then `switchOffMissing()` |
| What was removed, when that system tells you | At once | `switchOff()` |

The nightly run repairs what the others missed, and an unchanged product costs no write.

With **Akeneo**, ask for products with the
[`updated` filter](https://api.akeneo.com/documentation/filter.html) and page with
[`search_after`](https://api.akeneo.com/documentation/pagination.html). `updated` does not move when only something linked to the
product changed, unless you use
[`updated_including_linked_entities`](https://akeneo.helpjuice.com/import-export-data/track-product-updates-including-linked-entity-changes).
Do not start with its Events API: Akeneo supports that until 31 December 2026 and names the Event Platform as its successor
([Akeneo](https://api.akeneo.com/events-documentation/overview.html)).

## What a value looks like

| Property | Value |
|----------|-------|
| Text, number, date | As the product form holds it: `'Classic'`, `200`, `'2027-05-01'` |
| Translated | By language: `['en' => 'Classic', 'nl' => 'Klassiek']` |
| A choice, several choices | The code, or a list of codes; `IncomingChoice` for one that may be new |
| Yes or no | `true`, `false` |
| Images and files | `['ids' => [12, 15]]`, ids of Sulu's media. Upload them first with Sulu's media manager |

`null` empties a property. A property you leave out stays the editors' own.

## Who may change what

What your code fills in is read-only on the product page, with the name of the source beside it. An import or a copied
language leaves it alone, and *Change products* lists the product with the reason. Everything you leave out, such as search
engine texts, stock and prices, is typed in here as always.

- **`enabled`** left out: editors switch products on and off.
- **`categories`** left out: editors place products.
- **`variants`** given: the source says which there are. One it leaves out is switched off, because orders and carts still
  point at it.

A product that is gone there is switched off and says so. An editor can switch it on and go on without the source; when it
comes back, the source takes it over again. When the other system goes for good, `release('Akeneo')` gives every product to
the editors.

## Prices and stock

Stock from another system is a service of its own: [replace `StockInterface`](another-shop.md#the-stock) and tell
`OfferChangesInterface` when a number changed.

## Test it

Give your bridge rows as the other system sends them and read the products back with `ProductViewProviderInterface`. The
bundle does the same with an example in the shape of Akeneo's API: `tests/Support/Bridge/OutsidePim.php`.
