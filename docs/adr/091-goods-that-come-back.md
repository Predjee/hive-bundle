# ADR 091: Goods that come back are a context of the shop

## Status

Accepted (2026-12-28).

## Context

A withdrawal records that a customer wants out of a purchase, and a refund sends money. Between the two an editor had nothing: which goods are on their way, whether they
arrived, whether they can be sold again. Shops in the EU meet this with every order they send.

## Decision

1. **`Returns` is a context of its own, in the shop's module.** It has its own words, states and tables, and nothing in `Shop` knows it. It is no slice: without the shop's parcels, goods
   and shipping services it means nothing, and a shop without it is the exception, so `shop.returns` is on.
2. **A return follows the goods, a refund the money.** *Announced*, *received*, *settled* or *cancelled* say where the goods are. A return is settled by the refund that covers it, whoever made it and
   wherever, so the two never disagree.
3. **What it needs of others goes through a port**: `MoneyOfOrdersInterface` for the money, `ReturnLabelsInterface` for labels, `OrderLinksInterface` for the link in the account.
4. **A withdrawal of goods that went out starts a return.** The form stays the customer's notice; the return is what follows.
5. **The period is the shop's to set.** Hive starts at 14 days and says what the EU asks; it does not decide per country.

## Consequences

*Positive.* One place to look, stock and warehouse that are right without counting, no refund twice: the return is the key of its refund.

*Negative.* A refund is of whole units; less, for something that was used, is made at the payment provider.

## Alternatives considered

- **More states on the order.** Rejected: an order can come back in parts, and is sent at the same time.
- **A slice of its own.** Rejected: it would need so much of the shop that the boundary says nothing.
- **An exchange as a kind of return.** Rejected for now: a refund and a new order do the same, with the right VAT and stock.

## Affected contexts

Returns, Shop, Ordering, Account, Form (the webhook event).

## Enforcement

`deptrac` and the PHPStan rule for slices; `ReturnFunctionalTest` walks from the announcement to the money.
