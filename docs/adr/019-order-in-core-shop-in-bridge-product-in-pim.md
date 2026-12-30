# ADR 019: The order is of the money contexts, the shop sells, the catalogue owns the product

## Status

Accepted (2026-12-04). The catalogue and the shop came in this package instead of in a bridge ([ADR 023](023-one-package-with-catalog-and-shop.md)); the split of who owns what stayed.
Tax rates and business details are in [ADR 021](021-shop-settings-and-tax-rates.md), regimes in [ADR 029](029-tax-regimes-around-a-neutral-core.md).

## Context

Paying forms now cover event registrations, bookings and simple orders. Three gaps show up as soon as those forms are
used for real sales, and two more show up when they are combined with a product catalogue.

- **No order record.** A submission stores answers and `total_amount_cents`. The lines behind that total are
  recalculated from the form definition by `PriceCalculator` each time something needs them (`WizardReceiptInterface`).
  When an editor changes a price or removes an option after the sale, the receipt, export and webhook no longer
  match what the customer paid. Invoices, credit notes and refunds need lines that never change.
- **VAT is a Dutch rate, not a category.** `Form\Domain\Vat\VatRate` is an enum of the Dutch rates (`21`, `9`, `0`,
  `exempt`), stored as such in the field configuration. EU sales to consumers in other member states (OSS), reverse
  charge for business customers and a change of rate on a given date cannot be expressed.
- **No invoice and no refund.** `PaymentStatus::Refunded` exists as a status only. Businesses that sell through a
  form need a numbered invoice and a credit note when they refund, and want to refund from the admin.
- **Sulu's product bundle is a PIM only.** `sulu/product-bundle` (branch `3.0`, no release yet) models products,
  variants, attributes, families and associations. It has no price, VAT, stock, cart, checkout or order. It does
  support custom attribute types (`AttributeTypeInterface`).
- **A cart is not a form.** A wizard runs one form in one session. A cart spans product pages and visits.

The `@api` boundary (ADR 005, amended) is frozen at 1.0. Anything a shop needs from this bundle has to be a
stable contract by then, or the shop waits for 2.0 or builds on `@internal` types.

## Decision

1. **The catalogue owns the product**: what it is, and its tax category as a term of sale of the shop. It never holds a rate or a price ([ADR 026](026-tax-category-is-shared-rates-are-the-shops.md)).
2. **`Ordering` owns the order**, whatever it was for: a form with a price, tickets or a cart.
   - **An order per submission that costs money**, made in the transaction that stores the submission. Its lines (description, quantity, unit price, share of a discount, net, tax and total, where it
     came from) are written once and never calculated again. Receipts, mails, exports, webhooks, invoices and refunds read them. The order follows the payment; `PaymentCompletionGate`
     decides when a submission is complete.
   - **Tax** is a category on what is sold and a *decision* stored with each line: rate, jurisdiction and scheme.
   - **Business details** (name, address, tax number, bank account, invoice numbers) and tax rates are edited in the admin, because they change without a deploy.
   - **Invoices and credit notes** are of `Invoicing` ([ADR 046](046-invoices-get-their-own-context.md)): snapshots that never change, numbered without gaps under a lock. A refund makes a credit note.
   - **Refunds** go through `RefundingPaymentProviderInterface`, so a provider that cannot refund is still a provider.
   - **Availability** is a port with an item reference, `AvailabilityInterface`: places of a form, stock of the catalogue and times of an event are held in the same way, and come free when a
     submission is not paid.
3. **Three extension points of a form carry the shop**, and are useful without it:
   - **Form kinds:** which field types and steps a form has, and where it is listed. The checkout is a kind.
   - **Option sources:** a choice takes its options, prices and tax categories from somewhere else, such as products or tickets.
   - **Order line sources:** a form takes lines from somewhere else, such as a cart.
4. **`Shop` owns selling**: prices, the cart, delivery, the checkout form and what happens to an order until it is with the customer. Nothing uses it.

## Consequences

*Positive.* What a customer paid stays provable after any change. A form that takes money has invoices, refunds and tax without a shop. The shop proved the extension model: what it needed from forms
became public.

*Negative.* Many tables for money, also for a site that sells one thing. An order cannot be changed, only corrected with a refund or a new one.

## Alternatives considered

- **A shop inside this bundle:** a cart, catalogue and shipping would make the bundle a webshop platform that
  forms-only sites carry along, and would tie the bundle's release cycle to `sulu/product-bundle`.
- **Order lines and tax after 1.0:** order lines change what receipts, exports and webhooks read, and the tax
  resolver and refund interface are new `@api` contracts. Adding them after 1.0 would either break the promise or
  leave a second, parallel model next to the first.
- **Prices and VAT rates in the PIM:** rates depend on the customer's country, type and date, and prices on customer
  and channel. Both are commerce data; Sulu's PIM deliberately has neither.
- **The cart as a repeatable field in a form:** a form runs in one wizard session, while customers add products
  from many pages over several visits.
- **One recipe installing everything:** a Flex recipe configures its own package only; a pack is the supported way to
  install several.

## Affected contexts

`Ordering`, `Payment`, `Tax`, `Invoicing`, `Form`, `Submission`, `Notification`, `Catalog`, `Shop`; `Shared` (`Money`).

## Enforcement

- `PublicApiTest` and the BC check keep the new extension points `@api` and stable after 1.0.
- `deptrac.php`: no context of the core or the forms uses one about money, and nothing uses `Shop`.
- `tests/Unit/Shared/BridgesUseThePublicApiTest.php`: a bridge to another shop uses `@api` types only.
- Order line immutability and gap-free numbering are covered by tests, including the MySQL
  concurrency suite.
- The security guardrails and a security review cover the security of every new surface.
