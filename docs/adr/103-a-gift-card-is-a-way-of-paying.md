# ADR 103: A gift card is a way of paying, not a discount

## Status

Accepted (2026-12-30). Written down after it was built.

## Context

A shop sells gift cards and takes them. The quick way is a discount code with an amount: the machinery is there. But a discount lowers the price, and so the tax and the
invoice, while a card was paid for before and the goods still cost what they cost. A card also has a rest, can be used in two carts at once, and gets money back.

## Decision

1. **The order does not change.** Its lines, tax and invoice are the same with a card and without. A card pays a part of the total, through `PrepaidMeansInterface` of
   `Payment`, which knows nothing of cards.
2. **A balance is never stored.** A `GiftCard` has the amount it was sold for and a row for everything that happened (`GiftCardUse`): held, used, released or returned. What is
   left follows from those, so it can always be explained.
3. **Money is held when somebody goes to pay**, under a lock on the card, used when the order is paid, and released when the payment fails or is cancelled.
4. **What was paid online goes back first** at a refund, the rest on the card. The id of the refund is with the row, so trying again gives it back once.
5. **Selling a card is no taxed sale**; the tax is due when somebody orders with it. An editor chooses the tax category without a rate, as countries differ for a card that is
   good for one kind of goods only.
6. **The code is random and leaves by mail only.** A wrong address gets a new code as long as the card was not used.
7. **A card that cannot pay any more stops the order** instead of asking the full amount without a word.

## Consequences

*Positive.* The sales report, invoices and VAT needed no exception. Something else that pays before, such as credit of a customer, is another `PrepaidMeansInterface`.

*Negative.* A card goes with paying online only: an order that is paid afterwards has no moment at which money is held. One card per order.

## Alternatives considered

- **A discount code with an amount.** Rejected: the tax would be too low, and a rest needs a second code.
- **A balance in a column.** Rejected: two orders at once, or a refund that is tried again, make it wrong, and nobody can say why.

## Affected contexts

Shop, Payment, Ordering.

## Enforcement

`tests/Functional/Shop/GiftCardFunctionalTest.php`: a part, all of it, a payment that fails, a card that is empty meanwhile, and a refund.
