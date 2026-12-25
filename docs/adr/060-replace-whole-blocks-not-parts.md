# ADR 060: Let a site choose per block, and replace a block as a whole

## Status

Accepted (2026-12-25). Widened by [ADR 064](064-ask-hive-first-then-what-is-connected.md): several systems can be connected
at once, and a block is owned per product. Builds on [ADR 023](023-one-package-with-catalog-and-shop.md), which stays: one package, slices
that are switched on. Moves the CRM of [ADR 038](038-release-based-contracts.md) and the customer account of
[ADR 045](045-invoices-and-customer-account-get-their-own-release.md) one release later, to 0.12 and 0.13. [ADR 065](065-hive-sells-the-other-system-is-reached-by-its-api.md) puts other systems in 0.12, the CRM
in 0.13 and the customer account in 0.14.

## Context

- **Sites arrive with systems of their own:** a PIM such as Akeneo, a shop such as Sylius, a CRM such as HubSpot. They
  want the rest of Yiggle Hive around it.
- **How loose the slices are differs.** The catalogue uses nothing but `Shared`. Every other slice is built on forms.
  Payment, orders, tax and discounts use each other in both directions. At the time of this decision the shop used 51
  `@internal` types of other contexts besides `Shared`, 14 of them of the catalogue; a package outside this repository
  cannot.
- **Money has one owner.** Two systems that both work out a price, count the uses of a code or hold stock will disagree,
  and the customer pays for it.
- After 1.0 an interface cannot change freely, so the seams have to be drawn, and tried, before it.

## Decision

1. **Three blocks can be chosen: PIM, shop and CRM.** Each is the bundle's own, another system behind a bridge, or none.
   Forms, with payment, orders, tax and invoices, are the base and cannot be replaced.
2. **A block is replaced as a whole.** With a shop elsewhere, `shop.enabled` stays off and that shop owns the price, the
   cart, the discount codes, the checkout, the order and its stock. The bundle's own discount codes and payments keep
   serving forms. No part of the bundle's checkout asks another shop for a price or a code.
3. **A PIM elsewhere is copied, not asked.** Its products are brought into the catalogue under their external identifier,
   so search, filters, stock and product pages keep working when that system does not answer. What comes from there is
   read-only here.
4. **A bridge uses `@api` types only.** What it needs and cannot reach is a gap in this bundle, not in the bridge. An
   example of each kind lives in the tests, so the gaps show before 1.0.
5. **The shop becomes the first to follow the rule.** The `@internal` types of other contexts it uses may only become
   fewer.
6. **One package until there is a reason.** The boundaries are kept as if the slices were packages, so this repository
   can later be split into read-only packages without redesign.
7. **An installer asks for the blocks** and refuses combinations that cannot work. A bridge adds itself to its choices.

```mermaid
flowchart LR
    Forms[Forms, payment, orders, tax, invoices]
    PIM{PIM} --> Own1[Catalog] & Ext1[Another PIM, copied into Catalog]
    Shop{Shop} --> Own2[Shop] & Ext2[Another shop, whole]
    CRM{CRM} --> Own3[Own CRM] & Ext3[Another CRM]
    Forms --- PIM & Shop & CRM
```

## Consequences

### Positive

- A site keeps what it has and adds what it misses, and it is always clear which system decides about money and stock.
- The CRM is designed with this seam from its first day.

### Negative

- A site with another shop gets that shop's checkout, not the bundle's forms. That is the price of one owner.
- A copied PIM is as fresh as its last run.
- Untangling the shop is work without anything new to see.

## Alternatives considered

- **An interface around everything:** a cart, a price, a code and a stock each replaceable on its own. Every combination
  would need its own rules for rounding, reservations and refunds, and nobody could test them all.
- **Sylius' discount codes in the bundle's checkout:** two systems calculate one price, and a code that works once can be
  used in both.
- **Reading products live from the PIM:** its search and variants differ per system, and every page waits for it.
- **Replaceable forms:** checkout, registration and withdrawal are all forms. Replacing them replaces the bundle.
- **Separate packages now:** [ADR 023](023-one-package-with-catalog-and-shop.md) weighed this. Versions that have to fit
  each other cost one maintainer more than they give, as long as no other package exists.

## Affected contexts

`Catalog`, `Shop` and the coming CRM. `Shared` for the installer.

## Enforcement

- `BlockBoundariesTest` holds the `@internal` types of other contexts that `Catalog` and `Shop` use; a new one fails.
- `deptrac.php` keeps every other context away from `Catalog` and `Shop`.
- `PublicApiTest` keeps `@api` signatures closed.
