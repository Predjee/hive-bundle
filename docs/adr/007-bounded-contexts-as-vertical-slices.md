# ADR 007: Split the bundle into bounded contexts as vertical slices with one-way dependencies

## Status

Accepted (2026-11-27). The contexts are those after [ADR 031](031-contexts-after-the-commerce-split.md), the slices those of [ADR 071](071-slices-that-can-be-packages.md) and the modules those of
[ADR 090](090-one-package-with-modules.md).

## Context

Up to v0.4.2 the bundle was laid out by technical layer (`Entity/`, `Service/`, `Controller/`, `EventSubscriber/`).
A change to payments touched five directories, and nothing stopped mail code from reaching into payment
internals or the domain model from calling Doctrine or Sulu. Payments could not be switched off because every
part of the bundle could depend on them.

Sulu 3 organises its own bundles as vertical slices (`Domain`, `Application`, `Infrastructure`, `UserInterface`
per bounded context). Hosts that extend Sulu already know that layout, and the bundle wires into Sulu's admin,
trash, activity and references, so following it keeps the two codebases readable side by side.

## Decision

1. **Contexts.** Each is a namespace under `Yiggle\Hive\` and owns one subject:

   | Module | Contexts | Owns |
   |--------|----------|------|
   | `core` | `Shared`, `Processing` | What every context may use, and work in the background with its monitoring |
   | `forms` | `Form`, `Submission`, `Upload`, `Notification` | The definition of a form, what a visitor sends, files, mails and webhooks |
   | `commerce` | `Pricing`, `Discount`, `Tax`, `Payment`, `Ordering`, `Invoicing` | Everything about money |
   | `catalog` | `Catalog` | Products, categories and stock |
   | `shop` | `Shop`, `Returns` | Selling products, and what comes back |
   | `picking`, `warehouse`, `tickets` | `Picking`, `Warehouse`, `Ticket` | Rounds past the shelves, what lies where, who may come in |
   | `crm`, `account` | `Crm`, `Account` | Who did what, and what a customer sees of it |

2. **Layers inside a context.** A layer may use only the layers listed:

   | Layer | May use (same context) | Vendor code |
   |-------|------------------------|-------------|
   | `Domain` | `Domain` | Doctrine mapping, DBAL types, collections, `symfony/uid`, `symfony/validator` |
   | `Application` | `Domain` | as `Domain`, plus libraries that are not a framework (no Doctrine ORM/DBAL, Sulu, Twig, HttpFoundation, HttpKernel) |
   | `Infrastructure` | `Domain`, `Application` | anything |
   | `UserInterface` | `Domain`, `Application` | anything |

   `Infrastructure` and `UserInterface` never use each other: a controller reaches storage through an `Application` port, and an adapter never renders a page.

3. **Dependencies between contexts.** A context may use the `Domain` and `Application` of another, never its `Infrastructure` or `UserInterface`, and only in the direction
   `$contextRules` in `deptrac.php` gives:

```mermaid
flowchart BT
    core["core"]
    forms["forms"] --> core
    commerce["commerce"] --> forms
    catalog["catalog"] --> core
    shop["shop"] --> commerce & catalog
    picking["picking"] --> shop
    warehouse["warehouse"] --> picking
    tickets["tickets"] --> shop
    crm["crm"] --> shop
    account["account"] --> crm
```

   An arrow says what a module *may* use; what it cannot do without is in `needs()` of its slice. The core and the forms never use money, and the catalogue does not know it is sold.
   The few exceptions stand in `$extraAccesses` with a reason: contexts that extend the steps of a form use `Submission\UserInterface`, and every context may use the
   `Infrastructure` and `UserInterface` of `Shared`.

4. **One composition root.** `YiggleHiveBundle` and the `Slice` classes only wire. A slice names its contexts, options, passes and migrations; the bundle loads
   `config/services/<context>.php` and `config/prepend/<context>.php` of the slices that are on, in their order, so a later one can replace an alias of an earlier one.
   Only these classes may use every context.

## Consequences

*Positive.* A change to one capability stays inside one directory. The domain has no framework in it, so it is tested without a kernel. A module can be switched off without the
others noticing. Who looks for a class asks which context owns the subject.

*Negative.* What two contexts share goes through a port in the `Application` layer of the lower one, an interface where a direct call would have been shorter. The contexts of money use
each other in circles; that is debt `deptrac.php` names. Moving a class to another context changes its namespace, which is cheap for an `@internal` type and a breaking change for
an `@api` one.

## Alternatives considered

- **Keep the layer-first layout.** Rejected: it gives no unit to switch off, and every rule about who may call
  whom lives only in reviewers' heads.
- **One Symfony bundle per context.** Rejected: hosts would register and configure up to eight bundles, and the
  contexts share one configuration tree, one migration set and one admin navigation.
- **Contexts without layers.** Rejected: without a `Domain` that is free of Doctrine ORM and Sulu the model is
  tied to the framework version, and the Sulu 3 layout hosts know would be lost.

## Affected contexts

All contexts; all layers.

## Enforcement

`composer deptrac` (`deptrac.php`, part of `composer qa` and the CI workflow) fails when a class uses a layer or context
the rules above do not allow, including vendor code per layer. `deptrac.baseline.yaml` must stay empty: a
violation is fixed or the rule is changed by a new ADR, never baselined. `tests/Integration/Shared/DeptracRulesTest.php` proves that a
class that breaks a rule is caught. A new top-level directory is checked in review, as deptrac only sees the contexts it is told about.
