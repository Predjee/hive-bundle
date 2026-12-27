# ADR 086: Places and stock are two numbers

## Status

Accepted (2026-12-27).

## Context

A warehouse wants to know what lies where. The catalogue already counts what can be sold, takes units off when somebody orders, and may get that number from an ERP. Goods
that are sold still lie on the shelf until they are sent, so both numbers are right and differ.

## Decision

1. **The warehouse is a slice of its own** that needs the catalogue. Nothing uses it; the shop and order picking tell what they did through public events.
2. **Units per place are apart from the stock.** Goods that come in and a count that differs change both. Moving and sending change places only, as the stock went down when it
   was ordered. A stock that is counted elsewhere is never changed.
3. **What is sent is never refused.** What was not put away is left out, and the difference shows on the product. So a warehouse can start with one row.
4. **Picking places come before the reserve**, then in the order people walk. Which goods left which place is on record, so undoing puts them back there.
5. **Order picking keeps its own field** for the place until goods are put away, through `ShelfPlacesInterface`.
6. **A place is held while its units change**, places in one order, so two people at one shelf wait for each other and never overwrite or block each other.

## Consequences

*Positive.* The shop works the same with or without it. Both numbers are visible with their difference.

*Negative.* Two numbers can drift apart; people have to count. There are no batches, serial numbers or best-before dates.

## Alternatives considered

- **The stock is the sum of the places.** Rejected: every product would need a place before it can be sold, and a stock from an ERP could not be used.

## Affected contexts

Warehouse, Catalog, Shop, Picking.

## Enforcement

`deptrac.php`, `BlockBoundariesTest`, `SlicesTest`, `WarehouseFunctionalTest`, `WarehouseGoodsMySqlTest`.
