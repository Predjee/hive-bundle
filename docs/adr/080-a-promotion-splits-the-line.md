# ADR 080: A promotion splits the order line

## Status

Accepted (2026-12-26).

## Context

"3 for 2" and "second at half price" give some units of what is in the cart for less, without a code. An order has to stay right for tax, stock, invoices,
partial refunds and discount codes.

## Decision

- **A `Promotion` says: of every *n* units, the cheapest gets *p* percent off.** That is one rule for 3 for 2, one free with each one and the second at half
  price, with two numbers an editor understands.
- **Units for less are a line of their own at their own price**, also when that is zero. Tax, stock, invoices, refunds and codes see ordinary lines and
  know nothing of promotions. The parcel adds the lines of one product up again.
- `PromotedCart` decides which units, over all lines of the cart together. A unit counts for one promotion; the one that saves most goes first.
- For whom and on what is shared with price agreements in `CoveringInterface`, in the same fields of the admin.

## Consequences

*Positive.* Refunds, invoices, stock and tax work without knowing that a promotion exists, and a customer sees what was free.

*Negative.* One product can be on two lines of an order. A promotion that is more than *of every n, the cheapest for less* cannot be made.

## Alternatives considered

- **A line with a negative amount**, as discount codes have. It is spread over every line of the same tax rate, so a refund of the socks would take part of
  the discount on the shirts.
- **A lower price for all units of the line.** 20 euro for three does not divide by three, and the customer no longer sees what is free.
- **A rule engine with conditions and actions.** It can do more, and few editors can say what a cart will cost.

## Affected contexts

Shop, Account.

## Enforcement

`tests/Unit/Shop/Domain/PromotedCartTest.php`, `tests/Functional/Shop/PromotionsFunctionalTest.php`.
