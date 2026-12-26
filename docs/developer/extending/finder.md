# The finder: what fits what a visitor has

> **Who is this for:** developers who put the finder in a page, start it with a number of their own, or change how it looks.
> **What you will know:** the Twig function, the lookup interface, the addresses, and what the browser remembers.

An editor makes a property of the kind *Linked products* that visitors can filter on, such as *Fits*, and says which product types it can
name ([an example](../../user/catalog/examples.md#parts-that-fit-a-car)). From then on the bundle asks visitors which car, printer or other
thing they have. Nothing in the code knows about cars.

## Put it in a page

```twig
{# templates/pages/homepage.html.twig #}
<h2>Find the parts for your car</h2>
{{ hive_finder('fits') }}
```

`fits` is the code of the property. The function returns nothing when there is no such property, so a template can keep it while an
editor still sets things up. Give it a place to lead back to with a second argument: `{ category: id }`, `{ q: 'brake' }`, or
`{ product: id }` to answer whether that product fits.

To let editors choose where it stands, make it a block in your page template and draw it in that block's template:

```xml
<type name="part_finder">
    <meta><title lang="en">Find parts for a car</title></meta>
    <properties>
        <property name="title" type="text_line"><meta><title lang="en">Title</title></meta></property>
    </properties>
</type>
```

`hive_fit_url(code, productId)` gives the address of everything that fits one product, and `hive_fit_checks(product)` the addresses that say
whether a product fits, by the code of the property.

## Start with a licence plate

Or a serial number, a chassis number, or the number on a customer's contract: implement `FinderLookupInterface`, and the finder gets a text
field above its questions. Answer with the product, or with what you know; the rest is asked.

```php
<?php

namespace App\Catalog;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Catalog\Application\Fit\FinderLookupInterface;
use Yiggle\Hive\Catalog\Application\Fit\FoundByLookup;

/** Dutch licence plates, from the open data of the vehicle authority. */
final class DutchLicencePlate implements FinderLookupInterface
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly CacheInterface $cache,
    ) {
    }

    public static function key(): string
    {
        return 'plate';
    }

    public function property(): string
    {
        return 'fits';
    }

    public function label(string $locale): string
    {
        return $locale === 'nl' ? 'Kenteken' : 'Licence plate';
    }

    public function find(string $text, string $locale): ?FoundByLookup
    {
        $plate = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $text));
        if (strlen($plate) !== 6) {
            return null;
        }
        $car = $this->cache->get('plate_' . $plate, function (ItemInterface $item) use ($plate): ?array {
            $item->expiresAfter(86400);

            return $this->http->request('GET', 'https://opendata.rdw.nl/resource/m9d7-ebf2.json', [
                'query' => ['kenteken' => $plate],
                'timeout' => 3,
            ])->toArray()[0] ?? null;
        });

        return $car === null ? null : FoundByLookup::answers(['make' => $car['merk']]);
    }
}
```

- **Answers** go by the code of the question, with the code or the label of a choice in any case: `VOLKSWAGEN` finds *Volkswagen*. One that no
  product has is asked instead.
- **`FoundByLookup::product($articleNumber)`** is for a system that knows the very product, such as your own list of serial numbers.
- **Null** tells the visitor nothing was found and leaves the questions. A lookup that throws does the same and is logged.
- **Keep the answer for a while**: `find()` runs again on every question after it.
- A licence plate or serial number can lead to a person. The bundle does not store what a visitor typed, but it is in the address of the
  request, and so in the log of your web server.

## What it consists of

| Part | What it does |
|------|--------------|
| `catalog/_finder.html.twig` | The questions, or the one found: `finder` (a `FinderView`), `context`, `locale`, `url`, `fits` |
| `catalog/_fit.html.twig` | Above a list: the finder, or what the list is narrowed to |
| `catalog/_fit_check.html.twig`, `catalog/_fits.html.twig` | On a product: whether it fits, and everything it fits (`fit`, a `FitView`) |
| `catalog/finder.html.twig` | The finder as a page of its own, without JavaScript |
| `GET /_hive/{locale}/catalog/finder/{code}` | The next question: `step[<question>]`, `item`, `lookup[<key>]`, and `category`, `product` or `q` for where it stands |
| `?fit[<code>]=<product id>` | On a category or the search: only what fits; `all` shows everything |

Override a template or one of its blocks as any other ([Templates and styling](templates.md)). The texts are `yiggle_hive.catalog.finder.*`.

In the cart, `cart-fit` warns on the line of a product that does not fit what the visitor chose; the visitor can still order it, as it may be
for another car. The Stimulus controllers `catalog-finder` and `catalog-fit` keep the id of the product found in the browser, in `localStorage` under
`hive_fit`, by the code of the property. A category then starts with what fits; the search and other pages offer it. It holds no personal
data and never leaves the browser except in the address of the pages above. Switch both controllers off in `assets/controllers.json` to
remember nothing.

## How it scales

- With 10,000 cars and 2,000 parts that fit 60 of them each, a question takes about 0.2 seconds, a list less.
- The questions come from the database, which narrows by every answer at once; the lists from the search index. Without a
  [search engine](../../user/catalog/search.md) the finder works, and lists cannot be narrowed.
- Each product holds the ids of what it fits. Thousands of parts with hundreds of cars each are fine; when everything fits everything, use *A
  product without any fits everything* instead of naming it all.
- When a product changes, the pages of the first 200 things it fits are made again; others follow when their cache ends.
