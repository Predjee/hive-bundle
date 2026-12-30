# ADR 053: Give the catalogue attribute modes, values in parts, measurements and external identifiers, and show products without draft and live

## Status

Accepted (2026-12-23). Amends [ADR 023](023-one-package-with-catalog-and-shop.md) §3 and §5; its other decisions stay.
The roles *SEO title* and *SEO description* are replaced by SEO on the record in
[ADR 058](058-product-preview-and-seo-on-the-record.md) (2026-12-24).

## Context

- **`sulu/product-bundle` reached 1.0.0-RC2** (2026-12-17). ADR 023 rejected it as the PIM while it was unreleased.
  The reasons to own the catalogue still hold: its values hang on Sulu's dimension content, so every value exists per
  locale *and* per draft/live stage; the shape and storage of a value come from an XML form fragment per attribute
  type; numbers and dates are stored as floats; the entities are open classes with setters and string types.
- **Its model has ideas ADR 023 lacks.** An attribute's behaviour on variants is set per product family
  (`shared`, `variant_specific`, `overridable`) instead of one inheritance rule. Values with more than one part (a
  range) are rows keyed by part. Attributes carry an external identifier for imports. Number attributes take a unit
  from a measurement registry. Search through SEAL keeps one multi-valued, faceted field for every filterable choice,
  so a new attribute does not change the index schema.
- **ADR 023 §3 says a variant inherits every product value it does not set.** That lets an EAN or weight be set on
  the product and a shared description differ on one variant.
- **Draft and live are expensive for variants.** The bundle needs rules for a variant that is only live with its
  product, a review per variant per locale, and unpublishing variants with their product.
- **Hosting:** shared hosting, MySQL 8 or MariaDB, Loupe as SEAL adapter (ADR 023).

## Decision

### 1. An attribute's mode is set per product type

Each attribute of a product type has a mode, the enum `AttributeMode`, which owns the rules where a value may be set
and where it is required:

| Case | Editor sees (EN / NL) | Value set on |
|------|-----------------------|--------------|
| `Shared` (default) | Same for all variants / Gelijk voor alle varianten | the product only |
| `PerVariant` | Per variant / Per variant | each variant only; a product without variants holds it itself |
| `Overridable` | Per variant, product gives the default / Per variant, product geeft de standaard | the product as default, a variant may override it |

This replaces the inheritance rule of ADR 023 §3: only `Overridable` inherits. A **variant axis** stays a concept of
its own: a `PerVariant` single-choice or boolean attribute that the product type lists as an axis. Not every
per-variant attribute is an axis (an EAN is not); the axes generate variants from chosen values, and two variants of
one product never share all axis values.

### 2. A value may have parts, declared by its type in PHP

The value table gets a `part` column (`''` for a value of one part), part of its unique key with owner, attribute,
locale and position. `AttributeTypeInterface::parts()` returns the type's `ValuePart`s, each a name and a storage
kind; a range is `from` and `to`. No form fragment decides storage. Numbers stay `BIGINT` at the attribute's scale and
dates stay in their date column, never floats or timestamps. `structured` (JSON) is never used for a value with parts.

### 3. Measurements are an attribute type with families a host can add

The attribute type `measurement` stores an integer in the family's base unit at a fixed scale (milligram, micrometre,
microlitre), so changing the unit an attribute is shown and entered in changes no data, and filters compare across
products. Families implement `MeasurementFamilyInterface` (`@api`), registered with `#[AsMeasurementFamily('key')]`
and unique keys checked by `UniqueTaggedKeysPass`; unit factors are exact integers. The bundle ships weight, length
and volume.

### 4. Every catalogue entity has an external identifier

Product, variant, attribute, attribute group, attribute option, product type and category get a nullable
`external_id`, unique per table, from the Catalog's first migration. It is set through an intent method and shown
read-only under *Advanced*. Nothing uses it in v1; a later import (ADR 023 §9) needs no schema change.

### 5. The website shows a resolved view, without draft and live

A product has no draft/live stage, no versions and no review workflow: a saved change is live, as with forms. The
gates are *enabled* and completeness in the locale. SEO title and description are ordinary translatable properties.
Content around a product (blocks, campaigns) lives on a Sulu page that shows it through the product selection. The
rest of ADR 023 §5 stays: `ProductView`, Sulu routes per locale (variants reached as `?variant=` by default), smart
content, and SEAL search, with one multi-valued faceted field (`CatalogIndexFields::VALUES`) of `code:value` tokens for choices
and booleans and one integer field per filterable number or measurement. Search documents are filled by tagged `@api`
contributors, so the Shop adds price and stock.

### 6. Relations stay reference attributes

Accessories, cross-sell and spare parts are reference attributes (ADR 023 §3), not association types in
configuration. When the Shop needs to know which attribute means *cross-sell*, an association role on the attribute
is added then, registered in PHP.

### 7. Not in Catalog v1

Channels (completeness per channel), more than one variant level, and a per-value change history. The activity of a
product save names the properties that changed, never their values. A media property is in v1, as a reference
attribute to Sulu media.

## Consequences

### Positive

- Where a value lives is a rule of the type, checked server-side, instead of an editor's guess.
- A host adds an attribute type with parts or a measurement family in PHP, and both are searchable and filterable.
- Imports later need no schema change; numbers filter exactly.
- No publishing rules for variants; one row per value, not one per stage.

### Negative

- Editors get no preview or scheduled publishing of a product page; a page around the product is the way to stage it.
- `part` and the mode add a column and a rule to every value read and write.
- A measurement's base-unit scale is fixed per family; a family needing finer precision is a new family.

## Alternatives considered

- **`sulu/product-bundle` 1.0.0-RC2 as the PIM:** see *Context*; the model ideas are taken, the construction is not.
- **Products as Sulu content-rich entities (draft/live, versions, SEO tabs):** preview and versions for editors, but
  every presentation field and value exists per stage, and variants need publishing rules of their own.
- **Keep one inheritance rule (ADR 023 §3):** simpler, but lets values be set where they mean nothing.
- **The mode alone, without axes (as RC2):** no generation of variants and no uniqueness of a variant's combination.
- **Units only as a display setting on a number (as RC2):** a host cannot add a family, and values in different units
  cannot be filtered together.
- **Channels in v1:** none of the projects in view sells through more than one channel; adding a `channel` column later
  is a migration of one table.

## Affected contexts

`Catalog` (all layers), `Shop` (search contributors, later association roles), `Shared` (`UniqueTaggedKeysPass`).

## Enforcement

When the Catalog is built: unit tests for `AttributeMode` and axis uniqueness, `UniqueTaggedKeysPass` for `#[AsMeasurementFamily]`, `MySqlMigrationTest` for `part` and
`external_id`, and `PublicApiTest` for the `@api` interfaces.
