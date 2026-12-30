# ADR 083: A shipping service makes the label, Hive does the rest

## Status

Accepted (2026-12-27). Builds on [ADR 065](065-hive-sells-the-other-system-is-reached-by-its-api.md).

## Context

An editor marked an order as sent and pasted a tracking link. The label came from another website, where the address was typed again. Which carrier a shop uses differs per
country, and services such as Sendcloud know many at once.

## Decision

1. **A port in the shop**, `ShippingServiceInterface`, with several implementations at once. A delivery method names one and how it sends. Without any, nothing shows and
   nothing changes.
2. **The label is made first, then the order is sent.** When the second fails, the label is called off. A reference that stays the same for the same parcel keeps a second try from
   costing a second label.
3. **The delivery method is asked when a parcel goes**, not when the order was placed, so orders that wait can use a service that is connected today.
4. **A pick-up point is a delivery choice**: the checkout offers each point as an option of its delivery method. It needs no question of its own, no script and no change to a
   checkout that exists.
5. **The service tells, Hive does not ask**: `ParcelNewsInterface` takes news in any order and keeps the latest.
6. **Sendcloud is a package of its own** and uses `@api` types only. It speaks to version 3 of the API.
7. **A practice carrier** in the bundle makes labels that say so, to try the whole way without a contract.

## Consequences

*Positive.* One step instead of three, for one order, for a day's parcels and for a packed box. A carrier of somebody's own is one class.

*Negative.* The label is kept in the database with the order, until the order goes. Customs forms and return labels are left to the service.

## Alternatives considered

- **A separate field for the pick-up point.** Rejected: every existing checkout would have to be changed, and it only makes sense next to one of the delivery choices.
- **Making labels in the background.** Rejected: an editor stands at the printer, and a refused address has to be seen at once.
- **Adapters per carrier in the bundle.** Rejected: each is an API that changes on its own clock.

## Affected contexts

Shop, Picking.

## Enforcement

- `tests/Functional/Shop/ShippingFunctionalTest.php`: the label before the order, calling it off, and news in any order.
- `tests/Unit/Bridge/DhlTest.php` and `tests/Unit/Bridge/MyParcelTest.php`: what the services are asked.
- `tests/Unit/Shared/BridgesUseThePublicApiTest.php`: a service uses the public API only.
