# ADR 064: Ask Hive first, then whatever is connected

## Status

Accepted (2026-12-25). Widens [ADR 060](060-replace-whole-blocks-not-parts.md): a site no longer picks one system per block, it
connects as many as it has. The rule that money and stock have one owner stays, per product.

## Context

- [ADR 060](060-replace-whole-blocks-not-parts.md) named Akeneo, Sylius and HubSpot as examples. Sites come with an ERP, a till,
  a ticket shop or something made in house, and often with two of them at once.
- Replacing a service by alias is all or nothing: a shop that counts its mugs here and its bicycles in an ERP had to write
  both.
- A bridge that returns HTML decides how a price looks, so every bridge looks different and none follows the site's templates.
- Whoever installs Yiggle Hive expects Yiggle Hive to do the work, and anything else to be the exception.

## Decision

1. **A proxy stands before each port, and Hive comes first in it.** The rest of the bundle, the website and a host's own code talk
   to the proxy and never know who answered.
2. **What Hive has, Hive answers.** A connected system is asked only about what Hive leaves open:

   | Port | Hive answers when | Otherwise |
   |------|-------------------|-----------|
   | Stock | the catalogue counts the item | the first `ConnectedStockInterface` that counts it |
   | Selling | the bundle's shop has a price for the product | the first `ConnectedShopInterface` with an offer for it |
   | Products | an editor made it | the source that brought it in, for the fields it fills in ([ADR 061](061-a-field-has-one-owner.md)) |
   | CRM (0.12) | its own CRM is on | the connected ones, in order; all of them are told ([ADR 063](063-a-crm-is-told-and-asked.md)) |

3. **Any number can be connected,** by implementing one small interface. The order is the service's priority.
4. **One product has one seller and one count.** The proxy never adds up or compares, so nobody sees two prices.
5. **A connected system gives data, Hive shows it.** Price, button, filter, sorting and search engine data follow the site's own
   templates, whichever system is behind them.
6. **A system that does not answer is passed over** where people look. Where they order, its items count as sold out, because
   selling what is gone costs more than a sale that comes later.
7. **Without connections nothing changes:** no extra query, no extra field in the search index.

```mermaid
flowchart LR
    W[Website, shop, forms] --> P{Proxy}
    P -- first --> H[Hive]
    P -- what Hive leaves open --> A[ERP] & B[Another shop] & C[Anything else]
```

## Consequences

### Positive

- A bridge is one class with one to three methods, and is not about HTML.
- Moving goes product by product: give it a price here and it is sold here, take the price away and the other shop has it.

### Negative

- An item with a forgotten count or price here hides the connected system for it. The product page shows that count or price.
- A product of a connected shop is ordered there, so a visitor who buys from both has two carts.
- Pages ask a connected system while they are made. Its class has to remember answers; the page is cached after that.

## Alternatives considered

- **The connected system first.** Hive would then only fill gaps, and an outage there would change what Hive says.
- **A setting that says who owns what.** One more thing to keep right; a price or a count says it already.
- **One general connector for everything** (`connect(system)`, with actions and fields). It would know nothing of stock or
  prices, so every bridge would invent its own meaning.
- **One cart for products of several shops.** See [ADR 060](060-replace-whole-blocks-not-parts.md): no two systems work out one
  total.

## Affected contexts

`Catalog`, `Shop`, the coming CRM.

## Enforcement

- `ConnectedFunctionalTest`: Hive first, a connected stock sold through the bundle's checkout, and one that does not answer.
- `ShopElsewhereFunctionalTest`: a connected shop without the bundle's own.
- `BridgesUseThePublicApiTest` keeps the examples on `@api` types.
