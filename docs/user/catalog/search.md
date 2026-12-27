# Search and filters

> **Who is this for:** site builders setting up product search and filters.
> **What you will know:** how to give the catalogue a search index, keep it up to date, and what visitors get.

The catalogue searches through [SEAL](https://github.com/PHP-CMSIG/search). Without an engine, category pages list
their products in order without filters, the product search finds nothing, and the admin list searches names and
article numbers only.

Visitors find products by name, by every text of the product and by article number, also that of a variant. A number with spaces, dots
or dashes, such as `04E 115 561 H`, is also found as `04E115561H`. So put the numbers of other brands or the maker's own in a
*Text* property, with commas between them. The best match comes first, and visitors can sort by name or price instead.

```mermaid
flowchart LR
    Save["A product, price, stock<br/>or review changes"] --> Msg["ProductsChanged<br/>on the queue"]
    Msg --> Worker["Worker"] --> Index[("hive_catalog")]
    Index --> Search["Search"]
    Index --> Filter["Filters and counts"]
    Index --> Admin["The list in the admin"]
    Engine["Your SEAL engine:<br/>Loupe, Meilisearch, …"] --- Index
```

## Loupe on shared hosting

[Loupe](https://github.com/loupe-php/loupe) keeps the index in SQLite files and needs no search server:

```bash
composer require cmsig/seal-loupe-adapter
```

```yaml
# config/packages/cmsig_seal.yaml
cmsig_seal:
    engines:
        default:
            adapter: 'loupe://%kernel.project_dir%/var/indexes/'
```

A larger site switches to another SEAL adapter (Meilisearch, Typesense, Elasticsearch, OpenSearch, Solr, or Redis
with the RediSearch module) by installing it and changing `adapter`; the catalogue needs no change. The catalogue adds its index, `hive_catalog`, to the `default` engine.

## Build and keep the index

Create the index once:

```bash
bin/console cmsig:seal:reindex --index=hive_catalog --drop
```

Making a property *Visitors can filter on it* or switching that off needs no new index: the products that can have it are
indexed again by themselves. Text and *Yes or no* become a list to tick, as choices are. At most 16 number properties can be filters at once.

Every save of a product, its variants, its categories or its completeness queues
`Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged`. Route it to your worker, as in
[Installation](../installation.md); without routing it runs during the save.

## What visitors and editors get

- **Category pages** filter on the properties marked *Visitors can filter on it* that their products have, or on
  those the category chose under *Filters on this page*: choices and
  yes-or-no that some product shows, with their counts, and numbers and measurements *From* – *To* of the product
  types shown, with the lowest and highest value found as a hint, or as a slider where the property says so. With the bundle's JavaScript the list follows each
  change, so the *Filter* button is only there without it.
- **What fits**: where products have a property that says what they fit, lists start with *Choose: Car* and show what fits; see
  [Examples](examples.md#parts-that-fit-a-car).
- **Only what is available**: once the catalogue counts stock, category pages and the search offer a checkbox under
  *Availability* that
  leaves out what is sold out (`?available=1`). A product with variants stays while one active variant can be
  ordered. Product pages say *Sold out* for a product or variant with nothing left; the count itself is not shown.
- **Product search** at `/_hive/nl/catalog/search?q=…`, with the visitor's language in the address, finds texts in that
  language, with the same filters. Until something is typed it shows every product, so it is the page to link to as *Products* or *Shop* in
  your site's menu. Without a language, `/_hive/catalog/search` answers in the site's default one.
- **The admin product list** searches the texts of every property in the list's language.

Only active products complete in a language are found on the website; the admin finds all products. The sitemap
leaves out a product or category marked *Hide from search engines* or *Leave out of the sitemap*, and a page tells
search engines its canonical address, its other languages and, for a product, its schema.org data.

`bin/console yiggle:hive:check` tells whether the index exists and holds the products; a site that had products
before its search engine, or lost the index, runs `bin/console cmsig:seal:reindex --index=hive_catalog` once.
