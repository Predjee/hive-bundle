# ADR 054: Ship bulk editing and import/export in the catalogue as background jobs with extension points

## Status

Accepted (2026-12-23). Amends [ADR 023](023-one-package-with-catalog-and-shop.md) §9: bulk editing and import and
export are no longer left out of v1.

## Context

ADR 023 §9 kept import, export and bulk editing out of v1 until real demand showed their shape. Comparing the
catalogue with an established PIM showed they are basic behaviour: editors set up hundreds of products from a
spreadsheet, fix a value on fifty products at once and hand the catalogue to another system. Without them the
catalogue is only usable for a handful of products. The requirement is that both are dynamic: no column list or
operation list hard-coded in the bundle, and room for a host to add its own.

Constraints: shared hosting without long requests or workers that stay up; every rule of the catalogue must hold
for a change made in bulk; an import of thousands of rows must not leave half-applied products behind.

## Decision

1. **One job model for both.** A `CatalogJob` holds a kind, its input and counts; its items (a product to change, a
   row to import with its cells) are rows of their own. `RunCatalogJob` works through 50 items per message and saves
   each item on its own: a refused item is dropped whole and reported with its reason, and a retried message picks
   up after the last saved item. A trial run checks every item and keeps nothing. Workers per kind are tagged
   services.
2. **Every change goes through the catalogue's writers.** Bulk operations change a product only through
   `ProductEditorInterface`, and an import writes through the product and variant writers the admin form uses, so
   validation, uniqueness, axes and completeness behave the same way as in the admin form.
3. **Bulk operations are an `@api` extension point** (`BulkOperationInterface`): key, label, form fields in PHP, and
   `apply()` on one product. The bundle ships setting or emptying any property, activating, and categories.
4. **Columns come from the catalogue's setup.** Identity columns, then a column per property, per part of its value
   and per site language when it is translated, named by codes (`colour`, `size.min`, `name@nl`). Cells are the
   values the admin form holds, with choices by their code and several values joined by ` | `. An export imports
   again without changes, and a new property is a new column with no configuration.
5. **Formats are an `@api` extension point** (`CatalogFormatInterface`): a format only writes and reads rows of text.
   CSV ships (UTF-8 with a byte order mark; the separator is detected on import). XLSX is left to a host or a later
   release, as reading it well needs a spreadsheet library the bundle does not want as a dependency.
6. **Import never deletes.** A row without a parent is a product, with a parent a variant; rows match by external ID,
   then article number. A mapped column with an empty cell empties the value; a column left out is not touched.

## Consequences

- Positive: editors get the daily PIM tools; hosts add operations and formats in PHP; large changes run on shared
  hosting through the Messenger consumer cron.
- Negative: a job needs the Messenger consumer to run, like the catalogue's other background work; the import's
  column naming is a contract editors see in their files.
- Neutral: rows of a job stay in the database until removed; a cleanup of old jobs is a later concern.

## Alternatives considered

- **One request per change** — rejected: times out on shared hosting for hundreds of products.
- **A console command for import** — rejected: editors work in the admin, not on a server.
- **Configured column lists** — rejected: every setup change would need a configuration change.

## Affected contexts

`Catalog`.

## Enforcement

Functional tests cover a bulk change with a refused product, a round trip of export and import, a trial that keeps
nothing, and an import that reports each refused row. `PublicApiTest` keeps the `@api` contracts free of
`@internal` types.
