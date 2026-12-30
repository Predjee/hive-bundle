# ADR 059: Let the shop own the offer, and open the catalogue where the offer shows

## Status

Accepted (2026-12-25). Amends [ADR 023](023-one-package-with-catalog-and-shop.md) §6 and
[ADR 057](057-stock-in-the-catalogue-reservations-in-the-shop.md) §3.

## Context

- The catalogue is finished and the shop is next. Which data belongs to which was decided before either existed, so it
  is checked once more, against Sylius (a shop with its own catalogue) and Akeneo (a PIM without a shop).
- **Sylius** keeps product, price, stock on hand and on hold, tax category and *needs shipping* in one model. Its cart
  is an order in the state `cart`; an order has separate payment and shipping states.
- **Akeneo** wants current prices and stock kept out of the PIM and sent straight to the shop, because they change on
  another rhythm.
- Here catalogue and shop are slices of one package and one database, edited on one page by one editor.

Checking the code against the shop's needs shows these gaps:

| Need | Today |
|------|-------|
| Sold units come back after a refund | `StockInterface` can only take |
| Refunding one of two units frees one | `AvailabilityInterface` releases a whole submission |
| A price on each variant row | `ProductTabInterface` knows the product, not its variants |
| Prices in the import and export file | The columns are closed to other slices |
| A price filter and sorting by price | The search document is closed to other slices |
| Goods sent to another address | An order has billing details only, and VAT follows the billing country |
| Knowing what still has to be sent | An order has no fulfilment state |

## Decision

1. **The catalogue says what a product is, the shop says on which terms it is sold.**

   | Catalogue | Shop |
   |-----------|------|
   | Name, texts, pictures, properties, variants, categories | Price, earlier price and price history |
   | Article number, active, complete | Tax category and what kind of supply it is; only goods are sent |
   | Weight and size, as properties | Shipping methods and what they cost |
   | Units on hand | Units on hold, cart, fulfilment |

2. **Stock on hand stays in the catalogue.** Akeneo's reason to keep it out is a second system that is synchronised;
   there is none here. It is a record of its own, not a property, so it has its own rhythm. Holds are the shop's rules
   in the table forms already reserve with, so there is one mechanism for units that wait for a payment.
3. **An item is for sale when it has a price.** There is no second switch beside *Active*: an active product without a
   price is shown and cannot be ordered.
4. **The catalogue opens up in four places**, each an `@api` extension point that names no shop: fields per variant
   beside the product tab, columns in import and export, numbers in the search document, and stock that can be put
   back. The catalogue still depends on `Shared` only.
   Prices are entered and shown with VAT, unless the shop settings say that it sells to businesses only: consumers have
   to read what they pay, so it is no setting of its own. A buyer who pays no VAT, a business abroad or an export,
   pays the price without the seller's own VAT.
5. **The cart is a table of its own, not an order in a draft state.** Orders here are written once and never
   recalculated; Sylius' draft order would end that.
6. **An order can have a delivery address.** It is asked with field roles like the billing address, and VAT on goods
   follows the country they are sent to. Without one, the billing country counts as before.
7. **Fulfilment is a state of its own beside payment:** to send, sent, or ready for pick-up and picked up; nothing to
   send for services. The rules live in an enum, by [ADR 043](043-use-a-symfony-component-where-it-solves-a-generic-problem.md):
   nobody configures these states. An order can go in several parcels.
   Goods go out once the order is paid or costs nothing; a delivery method may start before the money of a transfer or
   cash is in, never before an online payment.
8. **Every price change is kept from the first day.** An announced reduction is compared with the lowest price of the
   thirty days before it, and history that was not kept cannot be made afterwards. The editor enters the new price;
   the shop works out the earlier one.
9. **A consumer can withdraw online.** The shop ships the withdrawal function EU law asks of web shops, as a form that
   ends in a request on the order; the editor decides on the refund.
10. **The checkout is a form, found by being online.** The visitor gets the online form of the kind *checkout* in their
   language, so there is no setting that can point to a form that is gone. Nothing is ordered that differs from what the
   visitor saw: a changed price, fewer units or a missing line sends them back to the cart.

Later decisions added prices for groups and quantities ([ADR 079](079-one-agreement-for-groups-and-quantities.md)), promotions ([ADR 080](080-a-promotion-splits-the-line.md)), labels of carriers
([ADR 083](083-a-shipping-service-makes-the-label.md)) and places in a warehouse ([ADR 086](086-places-and-stock-are-two-numbers.md)). Several storefronts are still out of scope.

## Consequences

*Positive.* The boundary holds without the catalogue knowing it is sold, and a site without a shop loses nothing. The
editor sees one product page. Price filtering uses the filters visitors already have.

*Negative.* The shop needs five more pieces of work than planned: opening the catalogue, delivery address, fulfilment,
withdrawal and price history. A host that replaces `StockInterface` has one more method to write.

## Alternatives considered

- **Move stock to the shop, as Akeneo advises.** A catalogue without a shop would lose *Sold out*, and the feed from a
  till would need a second path.
- **Prices as catalogue properties.** Every change would count towards completeness and the activity log, per currency
  and with history, and any property could be mistaken for the price that is charged.
- **Build on Sylius' components.** They bring their own product, order, tax and state models beside the ones here. Two
  models of an order is exactly what this package avoids. A project that needs what the list above leaves out is
  better served by Sylius itself.
- **Leave delivery and withdrawal to the host.** Every shop that sends goods to consumers needs them.

## Affected contexts

`Catalog` (extension points), `Submission` (releasing part of a reservation), `Form` (field roles for delivery), `Tax`
(country of delivery), `Ordering` (delivery address), and `Shop`.

## Enforcement

deptrac: `Shop` may use the core, the money contexts and `Catalog`; nothing uses `Shop`. A functional test boots a
catalogue without a shop. A MySQL concurrency test proves the last unit is sold once.
