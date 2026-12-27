# ADR 071: A slice says itself what it is made of

## Status

Accepted (2026-12-26). Builds on [ADR 007](007-bounded-contexts-as-vertical-slices.md),
[ADR 023](023-one-package-with-catalog-and-shop.md) and [ADR 033](033-money-questions-through-a-port-and-contributors.md).

## Context

The bundle is one package with parts a site switches on: payments, a catalogue, a shop, contacts, an account. They have to be able to become
packages of their own. The classes were nearly ready for that: the catalogue used no other context. What was around them was not:

- the bundle class named the attributes and compiler passes of every context, and one file held every option;
- forms could not be switched off, and the page template and the base classes of every page lived in them, so a catalogue could not do without;
- templates of forms and mails included those of payments and the shop;
- the processing screen knew mails and submissions;
- the catalogue showed stock fields and *Available* to a site that sells nothing.

## Decision

1. **A slice is a class** in `Yiggle\Hive\Slice`. It names its contexts, what it needs, its options (`config/definition/<key>.php`), its
   compiler passes and its unique keys. `YiggleHiveBundle` goes over the slices and knows none by name.
2. **What a slice needs is loaded before it**, and the build says so when it is off. Nobody else looks whether a slice is on: one that is off
   is not loaded.

   | Slice | Contexts | Needs |
   |-------|----------|-------|
   | `core` | Shared, Processing | |
   | `forms` | Form, Submission, Notification, Upload | |
   | `commerce` | Pricing, Discount, Tax, Payment, Ordering, Invoicing | `forms` |
   | `catalog` | Catalog | |
   | `shop` | Shop | `catalog`, `commerce` |
   | `picking` | Picking | `shop` |
   | `crm` | Crm | `forms`; shows orders with `commerce` and `shop` |
   | `account` | Account | `crm`; shows orders with `commerce` and `shop` |

3. **Forms are a slice like the others**, with `forms.enabled`, on by default. The core knows nothing of them.
4. **The slice that has something to show adds it.** The one whose screen it is offers a place: a field, a figure, a part of a mail or of a page.
   A template or an admin module never names one of a slice it does not need.
5. **Optional use is an optional argument**: `?OrdersOfSubmissionsInterface $orders = null`. The container leaves it out when the other package
   is not installed.
6. **Packages, when they come, are released together** with the same version, so they may use each other's `@internal` types. Only what a project
   or a bridge uses is `@api`.

## Consequences

*Positive.* `SlicesTest` starts a project for every sensible combination with the code of the other slices hidden from the autoloader, so a
hidden use fails there and not after a split. A site that only shows its products has no forms, no form mails and no form tables to look after.

*Negative.* One more step between a template and what it shows. The migrations and the admin build are still one: a split gives each package a
first migration of its own tables, and a module of its own.

## Alternatives considered

- **Split into packages now.** Rejected then: seven packages before 1.0 make every change seven releases. Since
  [ADR 087](087-a-package-for-every-slice.md) they are written from this one repository, which has one release.
- **Move prices and receipts out of forms.** Rejected: a form asks what it costs through a port with an answer without payments
  ([ADR 033](033-money-questions-through-a-port-and-contributors.md)), and every kind of form uses it.
- **Forms as part of the core.** Rejected: that is what held the catalogue back.

## Affected contexts

All.

## Enforcement

`tests/Unit/Shared/SlicesTest.php`: every context belongs to a slice, no slice names one it does not need, nobody reads another slice's switch,
and each combination boots without the code of the rest. `deptrac.php` guards the contexts.
