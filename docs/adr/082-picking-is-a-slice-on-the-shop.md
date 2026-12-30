# ADR 082: Order picking is a slice on the shop

## Status

Accepted (2026-12-27). Builds on [ADR 071](071-slices-that-can-be-packages.md) and
[ADR 065](065-hive-sells-the-other-system-is-reached-by-its-api.md).

## Context

Who sends more than a few orders a day does not want to walk to the shelves for each. A small shop wants none of that on its screens.

## Decision

1. **A slice of its own**, `picking`, that needs `shop`. It uses `@api` types of the others only: `OrdersToSendInterface` says what has to go out,
   `OrderHandlingInterface` sends it. A warehouse system of somebody else's can use the same two.
2. **A round** holds several orders, each in a numbered box. Goods are rows of one product for one line of an order; the same product in several
   orders is one stop. Picking says how many are in the boxes now, not how many came in, so sending the same twice does no harm.
3. **An order is in one round at a time.** The order's id stands in a unique column while it is open, so the database refuses the second, and it is empty
   afterwards.
4. **A shortage fills the first boxes first**, so it leaves as few orders waiting as it can. What did not go waits by itself: the shop knows what is left of
   an order.
5. **A set is picked by its parts**, unless it has a place on a shelf itself.
6. **Its own permission**, so whoever picks needs no right on submissions.

## Consequences

*Positive.* A shop without it has no menu, field or service of it. The shop knows nothing of rounds, and an order sent in another way leaves its box marked as not
needed.

*Negative.* The stock is not corrected by a shortage: whether a number is wrong or a product lies elsewhere is for a person to say.

## Alternatives considered

- **A view on *Orders*.** Rejected: a role that picks would need every right on submissions, and a small shop would see it too.
- **A round per zone or per picker at once.** Rejected for now: several rounds side by side do the same for a small warehouse.

## Affected contexts

Picking, Shop.

## Enforcement

- `tests/Functional/Picking/PickingFunctionalTest.php`: rounds, shortages, sets and the permission.
- `tests/Functional/Picking/PickingForAnotherShopFunctionalTest.php`: the same without the shop.
- `deptrac.php`: nothing uses `Picking`.
