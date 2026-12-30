# ADR 079: One agreement for groups and quantities, and pages that stay the same for everybody

## Status

Accepted (2026-12-26).

## Context

Shops give wholesale customers other prices and everybody a lower price for more at once. Pages with prices are cached for all visitors, and only the cart
and the checkout are personal. Who somebody is may be known by the account, or by another system.

## Decision

- **One record, `PriceAgreement`**: for a group or for everybody, on everything, collections or products, with a price or percentage from a number of units.
  Group prices and quantity prices are the same thing with another field filled in, also together.
- **The lowest price wins.** Agreements do not add up and have no order of precedence, so an editor can predict what a customer pays. A percentage goes
  off the regular price, not off a sale.
- **For everybody it starts at two units.** One unit for less is a sale, which has a beginning, an end and the lowest price before it.
- `AgreedPrices` works out an item's price in one place, for the cart, the order, choices in forms and pages.
- **Pages show what everybody pays.** While there are agreements with groups, each price carries a question, and the browser asks for all prices of a page at
  once at an address that is never cached. Without an answer the usual price stays; the cart is always right.
- **`BuyerGroupsInterface` says who is in which group.** The account implements it; the shop works without one.

## Consequences

*Positive.* Pages stay in the cache for everybody, and a new kind of group only has to say who is in it.

*Negative.* Who has a price of their own sees the usual one for a moment, until the browser has asked, and keeps seeing it without JavaScript; the cart is right.

## Alternatives considered

- **Price lists with a price per product.** Complete, but somebody has to fill in and keep hundreds of prices for "ten percent off".
- **A cache per group.** It needs a proxy that varies on something the visitor cannot choose, which a bundle cannot count on.
- **Agreements that add up, or with a priority.** Nobody can tell from the list what a customer pays.

## Affected contexts

Shop, Catalog, Account.

## Enforcement

`tests/Unit/Shop/Domain/AgreedPricesTest.php`, `tests/Functional/Shop/PriceAgreementsFunctionalTest.php`, `testAGroupSeesAndPaysItsOwnPrices` in
`tests/Functional/Account/AccountFunctionalTest.php`.
