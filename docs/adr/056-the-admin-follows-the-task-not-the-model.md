# ADR 056: Let the admin follow the editor's task, and let the code carry the model

## Status

Accepted (2026-12-24). Amends [ADR 055](055-four-screen-types-one-action-model.md) (which lists get a pane beside
them) and the catalogue screens of [ADR 053](053-catalog-model-after-sulu-product-bundle.md).

## Context

- ADR 055 made every list an editor uses daily a *workspace*: a list with the chosen record beside it. That fits the
  inbox, invoices and discount codes, where an editor handles records one by one and the pane holds the work (answers,
  the invoice as sent, a payment). For products, categories and the catalogue setup the pane only repeats the row, and
  *Edit* adds a click before the work starts.
- The catalogue's screens follow its data model: product types, properties, property tabs, categories, products and
  variants each have their own screen. To sell a T-shirt in sizes in a new category, an editor opens five of them in
  order: a property *Size* with its choices, a product type *T-shirt* that varies in it, a category, the product, and
  *Make variants*. Each screen is correct; together they ask the editor to know the model.
- A choice field offers only what exists. A missing category or colour sends the editor away from the product to
  create it, and back.
- The coming slices (shop, CRM, customer account) will add models of their own; without a rule each will show its
  model as screens again.

## Decision

1. **The interface follows the task; the code carries the model.** A screen is designed from what the editor sets out
   to do, not from the entities behind it. Rules, defaults and the order things must exist in are the code's work: a
   screen never asks the editor to create something first on another screen when it can be created where it is
   needed.
2. **A pane beside a list only where records are handled.** A *workspace* (ADR 055) is for lists whose records the
   editor works through one by one and where the pane shows what the row cannot: the inbox, invoices, discount codes,
   later orders. A list whose records the editor *manages* (products, categories, the catalogue setup, later
   customers) is a *list*: search, the *Show* menu, filters, badges and actions on what the list shows; choosing a row
   opens the record. Both are built on `assets/admin/shared/workspace` (`WorkspaceList`, `WorkspaceListStore`); a list
   simply has no `WorkspacePane`.
3. **Create where you choose.** A choice field over records the editor may add (a category, a choice of a property, a
   property of a product type, a product type) offers *New …* beside the existing ones. Typing a name that does not
   exist and confirming creates it with sensible defaults, through the same message as its own screen, and chooses
   it. The field never needs the other screen; that screen remains for renaming, ordering and cleaning up.
4. **One page per record.** A record's parts the editor fills in together (a product's details and its variants)
   are sections of one document page with an index, not tabs. Tabs remain for what is not filled in (activity,
   references, permissions).
5. **A task is measured in places.** A ticket that adds or changes an admin flow names the editor's task and the
   screens it takes. The catalogue's reference task, *sell a T-shirt in three sizes in a new category*, takes the
   product page and dialogs opened from it, nothing else.

## Consequences

**Positive**

- An editor who only enters products never has to open the catalogue setup.
- Lists open records in one click; the inbox-like pane stays where it adds information.
- New slices start from the task, which keeps their admin small.

**Negative**

- Choice fields that create records are more work than Sulu's selection field: each needs a *create* path, its
  defaults, and permission checks (creating a category needs the categories permission, not only the products one).
- The product page combines what are now separate tabs; the variants grid moves into it.
- Hosts that added a product tab through `ProductTabInterface` get a section of the product page instead; the
  interface keeps its contract, its rendering changes.

## Alternatives considered

- **Keep the workspace for products and only add a wizard for new products.** A wizard helps once, but every later
  change (a new colour, another category) still goes through the setup screens.
- **Hide the setup behind an *Advanced* switch.** Hides the problem without removing the trips between screens.
- **Generate the product type from the first product.** Attractive for a first product, but types are shared between
  products; silently creating one per product would fill the catalogue with near-duplicates. Creating one explicitly
  from the product's add dialog (decision 3) keeps it visible.

## Affected contexts

`Catalog` (admin screens, choice fields, product page), `Shared` (`assets/admin/shared/workspace`, a creatable
choice component), and every later slice's admin.

## Enforcement

- `tests/Unit/Catalog/Infrastructure/Sulu/Admin/CatalogAdminTest.php` asserts the product, category and setup lists
  register as lists, not workspaces.
- The reference task is walked through in the browser at each release rehearsal; a step outside the product page
  is a finding.
- The rest (designing from the task, creating where you choose) by review against this ADR.
