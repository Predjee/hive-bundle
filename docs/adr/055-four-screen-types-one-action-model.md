# ADR 055: Build every Yiggle Hive screen from four screen types with one action model

## Status

Accepted (2026-12-24). [ADR 056](056-the-admin-follows-the-task-not-the-model.md) narrows the
workspace to lists whose records are handled one by one. Amends [ADR 017](017-admin-follows-editor-tasks.md) (navigation), [ADR 022](022-admin-workspaces-over-records.md)
(workspaces also for records the editor works in daily) and [ADR 052](052-help-lives-in-the-admin.md) (help on every
view).

## Context

- Yiggle Hive registers 47 admin views. The form's tabs, the inbox, the shop settings and the house style follow the
  look of [ADR 040](040-own-admin-look.md); the forms list, invoices, discount codes, products, categories and the
  catalogue setup are Sulu's own list and form views. A product, a discount code and a form are all "a record the
  editor edits", yet each looks and behaves differently.
- There are five ways to save (bottom save bar, toolbar Save, none, Sulu's Save in a resource tab, a dialog
  button), the toolbar order differs per view, and Help (ADR 052) is on 6 of the 47 views.
- The navigation splits one task over places: a form at the top level, its money under *Sales*, the catalogue's
  setup and the technical *Processing* dashboard under *Hive settings*.
- The coming slices (shop, CRM, customer account) add many screens; without a closed set of screen types each will
  invent its own.

## Decision

1. **Four screen types, a closed set.** Every Hive view is one of:
   - *Workspace*: a list with the selected record beside it, a search, one *Show* menu of views with their counts, filter tokens and a
     status badge per row (the inbox, `yiggle_hive.inbox`, is the model). Since ADR 056 only for records handled one
     by one; a list of records the editor manages has no pane and a row opens its record (`ListFrame`).
   - *Document*: one record edited in sections, with a side index and one save bar (`yiggle_hive.settings_document`
     is the model, its sections built with `SettingsSectionBuilder`).
   - *Builder*: a canvas with a palette and a side panel (Steps & fields, `yiggle_hive.invoice_layout_editor`).
   - *Dashboard*: cards that each state what needs attention and lead to the fix (`yiggle_hive.form_overview`,
     `yiggle_hive.processing_overview`).
   Each type has one page frame in `assets/admin/shared/ui`; a view renders inside its frame and nothing else draws
   page margins, widths or the save bar. A Sulu list or form stays only where Sulu owns the data or a host extends
   it (activity, references, permissions, Sulu's selection fields). A Sulu form whose fields depend on the record
   (a product, after its type) or whose tabs other slices add (`ProductTabInterface`) stays Sulu's form and saves in
   the Hive save bar (`yiggle_hive.save_bar`), like *Steps & fields*.
2. **One action model.** A document or builder saves in its save bar, never in the toolbar. The toolbar holds only
   actions on the whole record, in this order: preview, the record's own actions (send a test, duplicate, copy a
   language, download), delete, help. Help is last and present on every Hive view.
3. **Help on every view.** `HelpAdmin` hangs Help on every Hive view, not only on views a
   `HelpFactsProviderInterface` reports on; the panel then shows the section overview, the facts where a provider
   has them, and the written topic. A field with money, tax, privacy or legal consequences carries one short line of
   help (`SettingsSectionBuilder::help()`) that says why it matters.
4. **Navigation by task.** Each slice places its own items ([ADR 071](071-slices-that-can-be-packages.md)):
   - *Forms*: the forms and what came in.
   - *Sales*: orders, returns, invoices and discount codes, then what is set up once.
   - *Shop*: prices, promotions, delivery, gift cards and reviews; *Catalogue*: products, categories, product types and properties.
   - *Order picking*, *Warehouse*, *Tickets* and *Contacts*, each with the slice that is on.
   - *Hive settings*: business settings, house style and invoice layout.
   - *Processing*: under Sulu's *Settings*, for the technical roles.
5. **Width.** A document uses the width it gets: index left, content up to a readable measure, a preview or facts
   column right on wide screens. Nothing below 1024 px loses a function.

## Consequences

**Positive**

- An editor who knows one Hive screen knows all; a new slice picks a screen type instead of designing a screen.
- Saving, help and record actions are found in the same place everywhere.

**Negative**

- The catalogue's products, categories and setup, the invoices and the discount codes are rebuilt as workspaces
  and documents; their Sulu list and form metadata go, and with them the host's way to extend those Sulu forms by
  XML. Hosts extend them through the Hive extension points instead (`ProductTabInterface`, list columns).
- Moved navigation items change where editors find them; a bookmark to a moved view keeps working only where the
  route stays the same.

## Alternatives considered

- **Restyle Sulu's list and form views.** Breaks ADR 040 point 2 (Sulu's chrome keeps Sulu's look) and would also
  restyle the host's own lists and forms.
- **Only align colours and spacing.** Leaves the five ways to save, the scattered Help and the navigation as they
  are; the inconsistency editors notice is in behaviour, not only in colour.
- **Keep *Processing* under *Hive settings*.** It mixes a technical dashboard into business settings an ordinary
  editor works in; under Sulu's *Settings* it sits with the other technical tools.

## Affected contexts

`Shared` (frames, `HelpAdmin`), `Form`, `Submission`, `Discount`, `Invoicing`, `Ordering`,
`Catalog`, `Processing`: their admin classes and admin JavaScript.

## Enforcement

- `tests/js/code_size.test.mjs` and `CodeSizeTest` keep frames and views within their limits.
- `tests/Unit/Shared/Infrastructure/Sulu/Admin/HiveScreensTest.php`: help is on every Hive view.
- The rest (screen type per view, toolbar order) by review against this ADR.
