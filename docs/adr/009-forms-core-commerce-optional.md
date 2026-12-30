# ADR 009: Keep forms and mails as the core and make Commerce an optional context the core never depends on

## Status

Accepted (2026-11-27), as amended by [ADR 031](031-contexts-after-the-commerce-split.md) (money is six contexts in one slice) and
[ADR 033](033-money-questions-through-a-port-and-contributors.md) (one port for questions about money).

## Context

The bundle started as a paid-registration wizard: prices, discount codes, VAT and Mollie payments were woven
through the submission flow, mails, webhooks, export and admin. Most sites that want multi-step forms with
mails and webhooks take no payments, yet they had to configure a payment provider, saw payment tabs in the
admin and carried payment columns in exports. Hosts that do take payments still expect 0.4 behaviour after an
upgrade.

The bundle is not a webshop: it has no cart, catalogue or order model, and adding those is out of scope.
Payments exist to hold or confirm a submission, not as a product of their own.

## Decision

1. **Money is one slice, `commerce`.** Prices, discounts, tax, payments, orders and invoices are contexts of it ([ADR 007](007-bounded-contexts-as-vertical-slices.md)). No context of
   the core or the forms uses a class of it.

2. **The forms ask through ports they own, with neutral defaults.** Where they need an answer about money, the port is theirs and the default does nothing commercial:

   | Port | Default | With `commerce` |
   |------|---------|-----------------|
   | `Form\Application\Pricing\PriceCalculatorInterface` | `NullPriceCalculator`: everything costs nothing | `PriceCalculator` |
   | `Form\Application\Pricing\FormPaymentProfileInterface` | `NoPaymentProfile`: collects nothing | `FormPaymentProfile` |
   | `Submission\Application\Completion\CompletionGateInterface` | `DirectCompletionGate`: never holds | `PaymentCompletionGate` |

   Commerce adds its parts to the screens of the forms with their autoconfigured interfaces ([ADR 008](008-extension-model.md)): mails, webhook fields, export columns, settings, sections beside
   a submission, personal data and setup checks.

3. **One switch**, `yiggle_hive.commerce.enabled`, off by default. A slice that is off has no services, routes, menus, permissions or tables ([ADR 084](084-a-site-has-the-tables-it-uses.md)).
   Templates ask about the form at hand with `hive_costs_money(form)`, never whether commerce is on.

4. **Two lifecycles.** A submission's `SubmissionStatus` (`submitted`, `awaiting_payment`, `completed`,
   `cancelled`) is independent of its payment attempts' `PaymentStatus` in `Payment`. The only coupling is the
   completion gate: Commerce holds a submission as `awaiting_payment` and completes or cancels it when the
   payment settles. See `docs/developer/architecture.md`.

5. **Data survives the switch.** Switching commerce off drops no tables. Price fields stored earlier still render and complete without a payment, and a payment mode stored on a form is
   ignored while it is off. `yiggle:hive:check` names tables nobody uses any more.

```mermaid
flowchart LR
    subgraph core[Core]
        Submission -->|asks| Gate[CompletionGateInterface]
        Form -->|asks| Price[PriceCalculatorInterface]
        Gate -.default.-> Direct[DirectCompletionGate]
        Price -.default.-> Null[NullPriceCalculator]
    end
    subgraph Commerce[Commerce, when enabled]
        PaymentCompletionGate
        PriceCalculator
    end
    Gate -.replaced by.-> PaymentCompletionGate
    Price -.replaced by.-> PriceCalculator
```

## Consequences

*Positive.* A forms-only site installs, configures and operates the bundle without knowing payments exist: no
provider keys, no payment routes, no payment tabs, columns or amounts in mails and webhooks. Payment code can
change without touching the submission flow. A host can hold submissions for something other than payment by
replacing the same gate.

*Negative.* Every commerce touchpoint in the core needs a port and a neutral default, which costs an interface
and a class where a direct call would do. What money adds to the steps of a form builds on `Submission\UserInterface`, an exception
`deptrac.php` names.
Because the default stays `true` in 0.x, forms-only hosts must switch it
off themselves until the default changes in a major release.

## Alternatives considered

- **A separate commerce bundle.** Rejected for now: it would need its own release cycle, configuration tree
  and migrations for a part that shares the submission table and admin screens. The context boundary keeps that
  split possible later.
- **Feature flags inside core classes.** Rejected: `if ($commerceEnabled)` spread through the core is how the
  coupling started; one switch at wiring time keeps disabled code out of the container.
- **Drop payments.** Rejected: paid registrations are a primary use case of existing hosts.
- **Grow into a webshop (cart, orders, products).** Rejected: other Sulu and Symfony packages do that; the
  bundle stays focused on forms, mails and payment of one submission.

## Affected contexts

All contexts of the slice `commerce`; the ports in `Form\Application` and `Submission\Application`.

## Enforcement

- `composer deptrac` (`deptrac.php`): no context of the core or the forms lists one of `$money` in `$contextRules`, so any use
  fails the build.
- `tests/Functional/Payment/CommerceDisabledFunctionalTest.php` (kernel
  `tests/Kernel/CommerceDisabledTestKernel.php`) asserts the container has no commerce services, the payment
  routes do not exist, and a form with an earlier price field completes without payment.
- `tests/Functional/Payment/CommercePaidFlowFunctionalTest.php` keeps the enabled path working end to end.
