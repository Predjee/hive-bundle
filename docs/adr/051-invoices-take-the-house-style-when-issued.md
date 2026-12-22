# ADR 051: Take the house style into a new layout version when an invoice is issued

## Status

Accepted (2026-12-22). Amends [ADR 049](049-one-brand-for-form-mails-and-invoices.md), section 5: when a layout
version takes the brand.

## Context

ADR 049 stores the brand values an invoice uses (accent colour, body and heading font, logo) in the invoice layout
version, so an issued invoice renders the same years later. It lets a version take the brand only when an editor
saves the layout: a changed house style reaches new invoices after a second step in *Sales > Invoice layout*, and the
editor warns while the two differ.

Running 0.8 on a real site showed what that costs:

- Nobody expects the second step. An editor who saves the house style sees the form and the mails change at once,
  and assumes the invoices did too; the next invoices still go out in the old style.
- Right after the upgrade the layout editor opens with "the house style has changed since this version", although
  no editor changed anything. Version 1 holds the look of the 0.7 invoices on purpose (`#222222`, DejaVu Sans), so
  that invoices issued before 0.8 keep it; any house style differs from it.
- The brand does not change only on the *House style* screen. A deploy changes `yiggle_hive.brand`, and a
  `BrandProviderInterface` of the host can return another brand at any time. No event is fired for either, so a
  rule that reacts to saving the screen misses them.

What must not change: an issued invoice is rendered from the version it was issued with (ADR 046), and versions are
never changed or removed.

## Decision

### 1. The brand is taken when an invoice is issued

`CurrentInvoiceLayout::version()` resolves the house style for the invoice (`InvoiceHouseStyle::brand()` and
`logo()`) and returns the current version when its hash equals that of the current definition with this brand and
logo. When it differs, it records a new version through `InvoiceLayout::saveVersion()`: the current definition, the
resolved brand and logo, `createdBy` empty. The invoice is issued with that version.

```mermaid
flowchart LR
    I[Issue an invoice] --> R[Resolve the house style<br/>for the invoice]
    R --> H{Same as the<br/>current version?}
    H -->|yes| C[Current version]
    H -->|no| N[New version:<br/>same layout, new style]
    C --> V[Invoice keeps<br/>this version]
    N --> V
```

One rule covers every source of the brand: the screen, the configuration and a host's provider. An editor never
has to save the layout to bring the house style to the invoices.

### 2. Inside the numbering lock

The version is taken inside the transaction that gives the invoice its number (`issueNumbered()`), which holds the
lock on the invoice sequence. Two invoices issued at the same time therefore never both add version *n + 1*, which
the unique key on `layout_id` and `number` would refuse.

### 3. A house style that cannot go on an invoice does not stop invoicing

`InvoiceBrand::of()` refuses an accent below 4.5:1 on white. The *House style* screen refuses such a
`primary_text` when it is saved, because links in the form and the mails need the same contrast. A configuration or
a provider can still produce one; then the invoice is issued with the current version, and `yiggle:hive:check` and the
layout editor name the house style as the reason invoices keep their previous look. Issuing an invoice is never
refused for its colours.

### 4. The layout editor shows, it does not warn

The editor shows the colour, fonts and logo of the next invoice read-only from the house style, with **Open house
style**, as ADR 049 says. The notice that the house style changed since the version goes. *Versions* names a version
that only took a new house style "House style changed" (its definition equals the previous one's, and it has no
author), so an editor can still see when the invoices changed look.

### 5. Version 1 stays the 0.7 look

The release migration is not changed: version 1 keeps the look of the invoices issued before 0.8, which are linked to
it. The first invoice after the upgrade takes the house style into version 2.

## Consequences

**Positive**

- A house style an editor saves is the one on the next invoice; the editor learns no second step.
- A deploy or a host's provider reaches the invoices the same way.
- An issued invoice still never changes, and every look an invoice went out in is a version.

**Negative**

- Issuing resolves the brand and reads the logo (at most `InvoiceLogo::MAX_BYTES`) for every invoice, to compare
  hashes. Invoices are issued one by one, so this is not on a hot path.
- Versions grow by one per change of house style that reaches an invoice, also for changes nobody made on purpose
  (a provider that varies). A provider that returns a different brand per webspace makes versions alternate; ADR 049
  already keeps the invoice channel to one brand for the shop.
- A house style that fails the contrast rule outside the screen is only reported, not enforced, so invoices can go
  out in an older look until someone reads the check.

## Alternatives considered

- **Keep the step in the layout editor (ADR 049):** the problem this ADR is for.
- **Make the version when the house style is saved**, through an event from `Shared` that `Invoicing` handles:
  misses configuration and providers, so it needs the check at issue anyway; with it, the event adds nothing but a
  second path.
- **Invoices read the live brand and store none:** an issued invoice would change look after the fact.
- **Store the brand on each invoice instead of in versions:** duplicates the logo bytes per invoice and splits the
  look of one document over two places.
- **Fix the notice by writing the resolved house style into version 1 in the migration:** invoices issued under 0.7
  would change look.

## Affected contexts

`Invoicing` (Application: `CurrentInvoiceLayout`, `InvoiceIssuer`, the layout editor data and its *Versions* list;
Domain: `InvoiceLayout::saveVersion()` unchanged), `Shared` (the *House style* screen refuses an unreadable
`primary_text`; `yiggle:hive:check` gains a line).

## Enforcement

- A functional test saves a house style, issues an invoice without touching the layout editor, and asserts the new
  colours on it and the old ones on an invoice issued before.
- A unit test on `CurrentInvoiceLayout` covers: same style keeps the version, another style adds one with the same
  definition, an invalid style keeps the current version.
- `MySqlMigrationTest` keeps version 1 equal to the 0.7 look.
- A test issues two invoices in one transaction-locked sequence and asserts one new version, not two.
