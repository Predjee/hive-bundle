# ADR 062: Move from one block to another in steps, with the old one finishing its work

## Status

Accepted (2026-12-25). Adds to [ADR 060](060-replace-whole-blocks-not-parts.md) how a site changes its choice later.

## Context

[ADR 060](060-replace-whole-blocks-not-parts.md) lets a site choose a PIM, shop and CRM. A site also changes its mind: it
grows out of the bundle's shop, or drops a PIM nobody fills in. Then two systems hold data at the same time, and:

- **Orders do not move.** An order placed yesterday still has to be sent, may be refunded, and a consumer in the EU can
  withdraw from it. Switching `shop.enabled` off takes the screens for that away.
- **Other systems connect in their own way.** Akeneo can list what changed since a moment and pages through it with a cursor
  ([filters](https://api.akeneo.com/documentation/filter.html),
  [pagination](https://api.akeneo.com/documentation/pagination.html)); its older
  [Events API](https://api.akeneo.com/events-documentation/overview.html) is supported until 31 December 2026 only. Sylius
  has a [shop API](https://docs.sylius.com/getting-started-with-sylius/using-api) that takes a cart to an order. HubSpot
  creates or updates [contacts](https://developers.hubspot.com/docs/api-reference/latest/crm/objects/contacts/guide) by email
  address or by a property of your own, and only the latter changes part of a contact.

## Decision

Each block moves in the way that fits what it holds.

| Block | Stands still while moving | Way |
|-------|---------------------------|-----|
| PIM | Nothing: products are copies | **Take over.** The first run of `ProductSyncInterface` finds products by external id, else by article number, and becomes the owner of what it fills in. `release()` gives everything back to the editors. |
| Shop | Orders, refunds, withdrawals | **Close, then switch off.** `shop.selling: false` takes no new orders and shows no prices, so the other shop can show its own. Orders are handled here until none is left. |
| CRM | Contacts and their history | **Send on.** What happened is told again to the new CRM from the submissions and orders, which stay here. |

1. **Open orders are never moved to another shop.** Their payment, invoice number and VAT belong to the system that made them.
2. **A move can be undone until its last step.** Nothing is deleted by switching a block off.
3. **The setup check says when the last step can be taken.**
4. **One owner at every moment.** At no point do two shops sell or two PIMs fill in the same field.

## Consequences

### Positive

- A site moves on an ordinary working day; there is no weekend on which everything has to be right at once.
- Going back is a setting, not a restore.

### Negative

- During a move there are two order lists to look at.
- A visitor's cart does not come along; the other shop starts with an empty one.

## Alternatives considered

- **A big switch with a data migration.** Orders with their payments, credit notes and stock movements have no equal in
  another shop, and a mistake is found by customers.
- **Our cart and checkout on another shop's API.** Sylius' API allows it, and visitors would notice nothing. But every rule
  on delivery, codes and payment then lives there while the forms ask for it here, so each question a customer has crosses
  two systems. It can be a bridge of its own for a site that needs it; the bundle does not build on it.
- **Two shops side by side for good,** such as one per product group. The visitor gets two carts.
- **Keep both CRMs equal in both directions.** Every field then needs a rule for who wins. One direction needs none.
- **Webhooks as the only way in.** One missed message is a wrong product nobody notices, and Akeneo's is being replaced. A
  run over what changed repairs itself; a webhook may only make it faster.

## Affected contexts

`Catalog`, `Shop`, the coming CRM.

## Enforcement

- `ClosingFunctionalTest` holds a shop that sells nothing and still handles orders.
- `ProductSyncFunctionalTest` holds taking over, giving back and coming back.
