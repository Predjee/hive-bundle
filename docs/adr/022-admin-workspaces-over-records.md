# ADR 022: Build the admin around editor workspaces, not around records

## Status

Accepted (2026-12-04). Extends [ADR 017](017-admin-follows-editor-tasks.md): the tabs stay as the detailed level, and
the workspaces sit on top of them.

## Context

Since ADR 015 and ADR 017, every setting has a clear place, and *Overview* shows how a form stands. Editors still
describe the admin as "Sulu forms, only neater". The cause is the shape, not single screens:

- **Records instead of people.** Submissions are a Sulu table, and the `SubmissionOverlay` opens through a toolbar
  action. Handling ten people means opening and closing ten overlays. Actions such as *Resend confirmation* sit in
  the list toolbar, away from the person they act on.
- **Cause and effect are invisible.** What happens after someone presses *Send* (payment, confirmation, notification,
  webhook) is spread over *Settings*, *Payment*, *Emails* and *Connections*.
- **Every form starts empty.** Steps, mails, payment and capacity are set up in five places, and the editor has to
  know they exist.
- **Two ways to sell.** With the shop bridge (ADR 019), a product can be sold through an order form or through the
  shop. Editors need to see which one they are using and why.

Phase 10 adds invoices, refunds and availability. These are the heaviest admin actions so
far. Screens built in the record model now would have to be rebuilt later. All admin JavaScript and the detail
contracts are `@internal` (ADR 005), so the direction can change before and after 1.0 without a BC break.

## Decision

1. **Workspaces per editor task, inside the Sulu shell.** A workspace is a custom Sulu view registered from
   `assets/admin/<context>/`. It uses Sulu's navigation, colours and typography, and never replaces the shell.
   Settings forms stay Sulu forms (ADR 016). Workspaces are for *handling* and *overseeing*, not for editing settings.
2. **Inbox per form.** The *Submissions* tab becomes a split view: people on the left, one
   person on the right. The pane renders typed sections (`answers`, `money`, `documents`, `history`, `notice`) built
   on the server by `SubmissionDetailBuilder` from `SubmissionSectionsInterface` implementations. Contexts
   add sections and section actions. The pane holds no business logic and does no money arithmetic.
3. **Money actions live where the person is.** Refund, invoice download and resend happen in the section they concern. They never go in a list toolbar. Irreversible actions go through `ConsequenceDialog`, whose
   button names the action and the amount. Amounts are server previews (ADR 020).
4. **The overview is the form's home.** It says how the form stands and what is missing, one line per setting, each with a link to change it. The lines come from
   `FormSettingsSummaryInterface` ([ADR 017](017-admin-follows-editor-tasks.md)). The horizontal route that was drawn here was not built.

5. **Start from an example.** *New form* offers examples such as a contact form, a registration or a quote, with their questions in place, or an empty form. An example is a `FormTemplateInterface`, also for
   a project, and builds an ordinary form: nothing of it stays behind.

6. **Form or shop: one line.** A form is filled in at once. A shop is products on many pages, collected in a cart. Examples never offer a shop; the checkout is a form the shop makes itself.

7. **Work of a shop has its own screen.** Orders are under *Sales*, submissions under *Forms*. Both open the same document of one submission.

8. **No WYSIWYG builder now.** The builder (ADR 014) stays. If editors turn out to get stuck inside it,
   the next step is editing in the preview, not a rebuild.

## Consequences

*Positive.* Handling people, money and documents happens in one place, with the keyboard. Invoices, refunds and availability get a
home with fixed rules instead of new toolbar actions. The route and goals reuse the summary and message contracts
that already exist. Forms and shop stay clearly apart for editors, matching the package split in ADR 019.

*Negative.* The inbox is our own React view instead of Sulu's list view, so list features such as column options
and adapters are ours to maintain. Section types become a small internal protocol between PHP and JS that needs
tests on both sides. Goals are presets that must keep up with new field types and mails.

## Alternatives considered

- **Keep Sulu's list view and improve the overlay:** fixes looks, not the open/close loop, and leaves money actions
  in the toolbar.
- **A separate admin outside Sulu (SPA):** breaks Sulu's permissions, navigation and activity log, and splits the
  editor's world in two.
- **A WYSIWYG builder first:** high cost for the host frontend CSS inside the admin, while the problems lie around
  the builder, not in it.
- **A generic flow editor (nodes and arrows):** powerful for technical users, but it forces non-technical editors to
  think in a graph. The route is fixed and linear because the lifecycle is.
- **A "shop" goal in *New form*:** mixes one-page forms with the cart and teaches editors the wrong model.

## Affected contexts

`Submission` (inbox, detail sections), the money contexts (`money` section, section actions for invoices, refunds and availability), `Notification`
(resend action, route stop), `Form` (route, goals), `Shared` (`ConsequenceDialog`, `StatusBadge`, `MoneyText`).

## Enforcement

- Node tests in `tests/js` cover the inbox state and section rendering. Unknown section types are skipped, and
  render is text-only under the DOM sink guardrail.
- Functional tests check that every section action endpoint enforces its own permission and per-form access, and
  that the detail response never carries a section action outside the context's allowlist.
- "Money actions live where the person is" and "goals never offer a shop" can only be checked in code review. A
  toolbar action is not wrong by type, so no tool can tell it apart from a legitimate one.
