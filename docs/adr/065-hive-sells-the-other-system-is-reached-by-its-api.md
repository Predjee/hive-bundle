# ADR 065: Hive sells, the other system is reached by its API

## Status

Accepted (2026-12-25). WooCommerce is built
([ADR 068](068-bridges-live-beside-the-bundle.md)); the others are open. Extends
[ADR 064](064-ask-hive-first-then-what-is-connected.md).

## Context

- The maintainer wants the packages of others used through their API, with all handling inside Hive. A visitor never leaves the site.
- With a connected shop of ADR 064 a visitor does leave, at *Order*. That fits a ticket shop, not a webshop whose back office
  happens to be Shopify or WooCommerce.
- Running another shop's own cart and checkout from Hive differs per shop, and some send the visitor to their own pages.
  Handing over a finished order differs far less:

  | Shop | An order from outside |
  |------|-----------------------|
  | [Shopify](https://shopify.dev/docs/api/admin-graphql/latest/mutations/orderCreate) | `orderCreate`, may be paid already |
  | [WooCommerce](https://developer.woocommerce.com/docs/apis/rest-api/v3/orders/) | `POST /orders`, may be paid already; that also lowers the stock |
  | [BigCommerce](https://docs.bigcommerce.com/developer/docs/admin/checkout-and-cart/orders) | `POST /v2/orders`, with an id of ours |
  | Shopware | `POST /api/order`; [developers report](https://forum.shopware.com/t/bestellung-per-rest-admin-api/101497) that it takes work |
  | Magento, Sylius, Lightspeed | To be tried; Magento may need a module |

- Bringing products in (`ProductSyncInterface`) and asking and taking stock (`ConnectedStockInterface`) exist already.

## Decision

1. **Hive handles the sale:** pages, search, cart, discount codes, VAT, delivery, checkout, payment, mails and invoice.
2. **A bridge only translates** between Hive's `@api` types and one API. It holds no rules about selling.
3. **Five moments, each with a port of its own,** so a bridge implements what its system can do:

   | Moment | Direction | Port |
   |--------|-----------|------|
   | Products | in | `ProductSyncInterface` |
   | Prices | in, kept as prices of Hive's shop | `PriceFeedInterface` |
   | Stock | in, kept as the catalogue's own; or asked live | `StockFeedInterface`, `ConnectedStockInterface` |
   | Orders | out, as they are now: placed, paid, cancelled, refunded | `ConnectedOrdersInterface` |
   | Handling: sent, with a track and trace link | in | `OrderHandlingInterface` |

4. **An order goes out in the background, from an outbox:** `OrderHandover` is written together with the order and holds which state each
   system knows. While that differs from the order's own state it is due, so a lost event, a crash or a restart heals by itself. Events
   only make it quicker. The other system being down never stops a visitor. What keeps failing is shown at the order, with a button to
   try again.
5. **Every fact has one owner.** Nothing is kept up to date in two directions.
6. **The site reads its own copy,** for orders too. Which system keeps a field is stored per item (`ItemFeed`), so editors read it.
7. **Stock goes down once.** The other system lowers its own stock by the order. A count from before it knew an order would put the units
   back here, so what it did not know at that moment is taken off the count. That is why orders and stock carry the same name.
8. **Without a bridge nothing changes:** Hive is the shop, the catalogue and the CRM.
9. **Each bridge is a package:** `yiggle/hive-shopify`, `yiggle/hive-woocommerce` and so on. The ports are frozen after both work.

## Consequences

### Positive

- One checkout in the site's own look for every system, tested once.
- An ERP or a till takes orders the same way as a webshop.

### Negative

- Discount codes and customer prices of the other shop do not count; Hive's do.
- Money arrives through Hive's payment provider, so a refund made in the other system has to be made in Hive as well.
- Between two counts the other shop may sell the last piece. A system that must never oversell can be asked live, at the cost of
  waiting for it.

## Alternatives considered

- **The other shop's cart and checkout through the port.** Differs per shop, and the visitor may have to leave.
- **Hive's own rules per connected shop,** to get to exactly its amounts. Two places that work out one amount.

## Affected contexts

`Catalog` (prices in), `Ordering` and `Shop` (orders out, handling in).

## Enforcement

`OrdersElsewhereFunctionalTest`, and later one set of tests every bridge runs: a second try, no answer, an unknown article, a price that changed, stock lowered once.
