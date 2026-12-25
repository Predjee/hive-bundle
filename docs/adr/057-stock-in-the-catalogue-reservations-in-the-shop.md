# ADR 057: Keep stock in the catalogue as its own record per sellable item, and leave reservations to the shop

## Status

Accepted (2026-12-24). Amends [ADR 023](023-one-package-with-catalog-and-shop.md) §6: stock is the catalogue's, the
shop reserves against it. Amended by [ADR 059](059-what-the-shop-owns-beside-the-catalogue.md) §4: units can be put
back (§3).

## Context

- ADR 023 §6 puts stock in the shop: an `AvailabilityInterface` implementation for `shop:` item references. Until the
  shop (0.10) ships, the catalogue has no stock at all: not on the product page, not in the list, not in import and
  export, not in *Change products*.
- Editors see stock as part of the product. A catalogue site without a shop still wants to show *Sold out* or keep
  stock in step with a till or ERP, and the usual feed from such a system is a spreadsheet of article numbers and
  counts.
- ADR 056: the interface follows the task, the code carries the model. Stock on the product page says nothing yet
  about where it is stored.
- Stock changes on a different rhythm from product information: every sale, every quarter-hour feed, two buyers on
  the last unit at once. Product values are versioned through activities and completeness, read by the resolved view,
  and written through the property types; none of that fits a counter that must not lose an update.

## Decision

1. **The catalogue owns stock.** A `Stock` entity in `Catalog/Domain/Model`, one row per sellable item: the product
   for a product without variants, else each variant. Its table `hive_catalog_stock` holds the item and `on_hand`
   (a whole number, never below zero). No row means stock is not kept for that item: it is always available. Stock is
   never an attribute or a value row, and it does not count towards completeness.
2. **Changes are atomic and named.** Editors and feeds either *set* a count or *add* or *take* units. Each is one
   message (`SetStockMessage`, `AdjustStockMessage`) and one statement on the row (`on_hand = on_hand + :delta` with a
   guard against going below zero), so parallel changes never lose an update. A change dispatches the `@api` event
   `StockChangedEvent` (item id, product id, new and previous count) and queues the product for the search index; it
   is not a product change, so it raises no `ProductChangedEvent` and no activity per unit.
3. **Read through one `@api` port.** `StockInterface` (`Catalog/Application/Stock`) answers `onHand(itemId): ?int`
   and `take(itemId, quantity)`. The catalogue's own screens, the website and the shop use it; a host replaces it to
   read stock from elsewhere.
4. **Reservations stay the shop's.** The shop's `AvailabilityInterface` implementation for `shop:` references (ADR
   019) holds units against `StockInterface::onHand()` minus its open holds, and calls `take()` when a hold is
   confirmed. The catalogue knows nothing of holds, carts or payments.
5. **Shown where the editor works (ADR 056).** The count sits with the product's details, or on each variant row; the
   list shows *Sold out* at zero and *Low* at or below the catalogue's *low stock* setting; *Show* offers *Sold out*;
   *Change products* sets, adds or takes; import and export carry a `stock` column, and a file with only article
   numbers and stock changes nothing else.
6. **The website shows availability, not the count.** The resolved product view and the search document carry
   `available` (no row, or `on_hand` above zero); category and search pages can filter on it, and a product page says
   *Sold out* per variant. The count itself is not printed unless a host's template asks `StockInterface`.
7. **Off by default.** An empty count keeps the item untracked, so an existing catalogue behaves as before; the low
   stock setting is empty until an editor fills it in.

## Consequences

*Positive.* A catalogue site gets stock without the shop, the shop gets a stock it only has to reserve against, and a
till or ERP feed is an ordinary import. The counter is one row with atomic statements, so a concurrency test can prove
that no unit is sold or counted twice.

*Negative.* The release migration of 0.9 gains a table. A host that keeps stock in another system still sees the
catalogue's fields until it replaces `StockInterface` and hides them through the form section extension point. One
count per item: several warehouses or locations are not in v1.

## Alternatives considered

- **Stock as a property of the product type.** Rejected: every change would write value rows, enter completeness
  and the activity log, and pass the property type's validation; two parallel sales could overwrite each other.
- **Stock only in the shop (ADR 023 as it stands).** Rejected: catalogue sites without a shop get nothing, and the
  editor's import and bulk changes would need a second path once the shop ships.
- **An own `Inventory` context with its own switch.** Rejected for now: one more slice and switch for a single counter.
  Warehouses, locations or batches would justify it; they are not in v1.

## Affected contexts

`Catalog` (Domain, Application, Infrastructure, UserInterface), and the future `Shop` (its `AvailabilityInterface`
implementation).

## Enforcement

- deptrac: the shop reaches stock only through `StockInterface`; `Catalog` depends on `Shared` only.
- A MySQL concurrency test: parallel takes on the last units never take more than there are, and parallel adds lose
  nothing.
- `PublicApiTest` keeps `StockInterface` and `StockChangedEvent` free of `@internal` types.
- Code review for the rest: no stock in attributes or value rows.
