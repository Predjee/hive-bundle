# ADR 085: Order picking asks for its orders

## Status

Accepted (2026-12-27).

## Context

Order picking stood on our shop: a round pointed to its orders in the database, and products came from our catalogue. A warehouse that sends what another shop
sells could not use it.

## Decision

1. **Picking has its own words for an order**, `OrderToPick`, and asks every `OrdersToPickInterface` for them. Our shop is one of those, found by the container when it is on.
2. **An order is known by its source and its id there.** A round keeps that and the number people know, no relation, no name and no address. What is shown of a customer is
   asked again each time, so nothing stays here when the shop forgets somebody.
3. **What products look like is a second question**, `ItemsInterface`, and where they lie a third, `ShelfPlacesInterface`. The catalogue answers the second by item or
   by article number; without it the order says itself what to look for.
4. **No answer is not an empty list.** A source that is down says so, and a round goes on.

## Consequences

*Positive.* Order picking needs only the core. Several shops share one warehouse and one round.

*Negative.* The database no longer removes a round with its order; what is done goes after `picking.keep_days`. Another shop is asked over the network, so its adapter keeps an
answer for a moment.

## Alternatives considered

- **Copy orders from elsewhere into our own order tables.** Rejected: that needs payments, tax and invoices for something already sold.

## Affected contexts

Picking, Shop, Catalog.

## Enforcement

`SlicesTest` boots picking alone. `PickingForAnotherShopFunctionalTest`.
