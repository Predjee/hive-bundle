# Shop model

> **Who is this for:** developers implementing or reviewing the `Shop` context.
> **What you will know:** its tables, how long a cart lives, and where every line of an order comes from.

Terms are those of the [glossary](glossary.md). The shop reads the catalogue through `@api` types only: products as
`ProductViewsInterface` gives them, ids through `ProductDirectoryInterface`, stock through `StockInterface` and
`LowStockLevelsInterface`. It never queries the catalogue's tables.

## Tables

The tables a cart, an order and its goods use. All tables of the shop are in [Data model](../data-model.md#shop).

```mermaid
erDiagram
    catalogue_item ||--o{ hive_shop_prices : "costs"
    catalogue_product ||--o| hive_shop_terms : "is sold on"
    catalogue_item ||--o{ hive_reservations : "held"
    hive_shop_carts ||--o{ hive_shop_cart_lines : "holds"
    catalogue_item ||--o{ hive_shop_cart_lines : "wanted"
    hive_shop_delivery_methods ||--o{ order : "delivers"
    order ||--o| hive_shop_fulfilments : "is sent"
    order ||--o{ hive_shop_withdrawals : "is withdrawn from"
```

| Table | Holds |
|-------|-------|
| `hive_shop_prices` | product, item, currency, amount in cents (empty: the price ended), start. The newest row that has started is the price; older rows are the history. Rows are only added. |
| `hive_shop_terms` | per product, and per variant where it differs: tax category and what kind of supply it is; only goods are sent |
| `hive_reservations` | the forms' own table, with `shop:` and the item's id: submission, units, held until, state, units short |
| `hive_shop_carts` | hash of the random token in the visitor's cookie, last changed, and the submission and moment of the last order placed with it |
| `hive_shop_cart_lines` | cart, product, item, units, and the name and price the visitor saw: to name what is gone and to say that a price changed, never to charge; one line per item |
| `hive_shop_delivery_methods` | name per language, send or pick up, VAT category, and the prices as JSON: countries, price and from which amount it is free |
| `hive_shop_fulfilments` | order, state, tracking link, moments |
| `hive_shop_withdrawals` | order, what is withdrawn, moment received |

## Stock and holds

```mermaid
stateDiagram-v2
    [*] --> Held: order placed
    Held --> Sold: paid, units leave the stock
    Held --> Free: payment failed or hold expired
    Sold --> Returned: refunded and put back
    Free --> Sold: paid after all
```

Holds are the reservations forms already have, so the refund dialog, the inbox and retention know them without a second
mechanism. Holding, selling and putting back run under the item's stock lock (`StockInterface::exclusively()`), in the
transaction that stores the order.

A cart never holds units: opening carts would empty the shop. Units are held when the order is placed. A payment that
arrives after its hold expired is honoured even when nothing is left; stock stays at zero and the organisation is told
which order it cannot send. A refund puts back the refunded units only, and only when the editor says they can be sold
again.

## Where an order line comes from

| Line | From | Priced |
|------|------|--------|
| Product | cart line | at the moment of ordering, never from the browser |
| Delivery | chosen method and the country of delivery | from the method's price for that country |
| Fee or extra | a price field on the checkout form | as in any form |
| Discount | a discount code | over products and extras |

The order copies label, price and tax, so later changes in catalogue or shop never reach it.

## Lifetimes

| What | How long |
|------|----------|
| Cart | 30 days (`shop.cart_days`) after its last change, then removed by the scheduler |
| Hold | the reservation period forms use |
| Price history | until the product is gone from the catalogue and its trash |

The cart is emptied when its order is paid, or placed to be paid later.

## States

Fulfilment is an enum with its own rules and not a Symfony Workflow: its states are fixed and nobody configures them
([ADR 043](../../adr/043-use-a-symfony-component-where-it-solves-a-generic-problem.md)).
