# ADR 076: A sale is a record of its own

## Status

Accepted (2026-12-26).

## Context

A price has a start and never changes afterwards, so what something cost earlier stays known. The law compares a reduction with the lowest
price of the time before it. A sale has an end as well, and its product goes back to a price that may have changed meanwhile.

## Decision

A `Sale` holds a product, what it does to a price (a percentage off, or an amount) and from when to when. `PriceHistory` lays it over the
regular prices at the moment asked, so the cart, the checkout, lists and the earlier price all follow without anything being switched over.

- It goes for the product and its variants; one that costs less than the sale keeps its price.
- A product has one sale at a time, running or still to come. One that has begun is ended, never rewritten or deleted.
- Lists, the search index and cached pages hold a price from when they were made. A task every five minutes tells them when a sale began or
  ended. Until then they show the old price, while the cart and the checkout already charge the right one.

## Consequences

*Positive.* Nothing is switched at the start or the end of a sale, so nothing is wrong when a server stands still. What something cost before a sale stays known.

*Negative.* Lists and cached pages can show the old price for up to five minutes.

## Alternatives considered

- **A price row at the start and one at the end.** A price changed during the sale would be undone at its end, and nobody could tell a sale from
  a price.
- **A percentage worked out into prices.** A variant added during the sale would not have it.

## Affected contexts

Shop.

## Enforcement

`tests/Unit/Shop/Domain/PriceHistoryTest.php`, `tests/Functional/Shop/PricesFunctionalTest.php`.
