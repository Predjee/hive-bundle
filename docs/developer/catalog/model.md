# Catalog model

> **Who is this for:** developers implementing or reviewing the `Catalog` context.
> **What you will know:** its tables, keys and indexes, how values are stored and resolved, and what may be deleted.

Terms are those of the [glossary](glossary.md). Decisions behind them: [ADR 023](../../adr/023-one-package-with-catalog-and-shop.md)
§3 and [ADR 053](../../adr/053-catalog-model-after-sulu-product-bundle.md).

## Tables

Every table is `hive_catalog_*`, made when the catalogue is switched on.
Identifiers are UUID v7 strings (`VARCHAR(36)`, like the rest of the bundle), except the value table's own key. `external_id` is a nullable
`VARCHAR(255)`, unique per table. Labels per locale live in a `*_translations` table per entity, unique on
(owner, locale), so admin lists sort and search on them in SQL.

```mermaid
erDiagram
    hive_catalog_attribute_groups ||--o{ hive_catalog_attributes : "groups"
    hive_catalog_attributes ||--o{ hive_catalog_attribute_options : "offers"
    hive_catalog_product_types ||--o{ hive_catalog_product_type_attributes : "has"
    hive_catalog_attributes ||--o{ hive_catalog_product_type_attributes : "used in"
    hive_catalog_product_types ||--o{ hive_catalog_products : "types"
    hive_catalog_products ||--o{ hive_catalog_variants : "has"
    hive_catalog_products ||--o{ hive_catalog_values : "owns"
    hive_catalog_variants ||--o{ hive_catalog_values : "owns"
    hive_catalog_attribute_options ||--o{ hive_catalog_values : "chosen in"
    hive_catalog_categories ||--o{ hive_catalog_product_categories : "holds"
    hive_catalog_products ||--o{ hive_catalog_product_categories : "in"
    hive_catalog_products ||--o| hive_catalog_stock : "counted"
    hive_catalog_variants ||--o| hive_catalog_stock : "counted"
```

| Table | Columns | Keys and indexes |
|-------|---------|------------------|
| `hive_catalog_attribute_groups` | `id`, `code` `VARCHAR(60)`, `position`, `external_id` | unique `code` |
| `hive_catalog_attribute_group_translations` | `group_id`, `locale`, `label` | PK (`group_id`, `locale`), FK cascade |
| `hive_catalog_attributes` | `id`, `code` `VARCHAR(60)`, `type` `VARCHAR(40)`, `group_id`, `position`, `translatable`, `unique_values`, `filterable`, `settings` `JSON`, `external_id` | unique `code`; FK `group_id` restrict |
| `hive_catalog_attribute_translations` | `attribute_id`, `locale`, `label`, `help` | PK (`attribute_id`, `locale`), FK cascade |
| `hive_catalog_attribute_options` | `id`, `attribute_id`, `code` `VARCHAR(60)`, `position`, `external_id` | unique (`attribute_id`, `code`); FK cascade |
| `hive_catalog_attribute_option_translations` | `option_id`, `locale`, `label` | PK (`option_id`, `locale`), FK cascade |
| `hive_catalog_product_types` | `id`, `code` `VARCHAR(60)`, `external_id` | unique `code` |
| `hive_catalog_product_type_translations` | `product_type_id`, `locale`, `label` | PK, FK cascade |
| `hive_catalog_product_type_attributes` | `product_type_id`, `attribute_id`, `position`, `required`, `mode` `VARCHAR(20)`, `axis_position` nullable `SMALLINT` | PK (`product_type_id`, `attribute_id`); FK type cascade, attribute restrict. Axis positions are kept unique by `ProductType`, as a key would refuse two axes swapping places in one flush. |
| `hive_catalog_products` | `id`, `product_type_id`, `sku` nullable `VARCHAR(64)`, `enabled`, `external_id`, `created_at`, `changed_at`; `source` nullable `VARCHAR(64)`, `source_fields` `JSON`, `source_gone`: the system it comes from and what that fills in | FK `product_type_id` restrict; indexes (`product_type_id`, `enabled`), `source` |
| `hive_catalog_product_syncs` | `product_id`, `checksum` of what the source said last, `seen_at` | PK `product_id`; FK cascade |
| `hive_catalog_variants` | `id`, `product_id`, `sku` nullable `VARCHAR(64)`, `enabled`, `position`, `axis_key` `VARCHAR(255)`, `external_id`, `created_at`, `changed_at` | FK `product_id` cascade; unique (`product_id`, `axis_key`) |
| `hive_catalog_skus` | `sku` `VARCHAR(64)`, `product_id`, `owner_id` (the product or variant holding it) | PK `sku`; FK `product_id` cascade |
| `hive_catalog_values` | see [Values](#values) | |
| `hive_catalog_completeness` | `owner_id`, `locale`, `product_id`, `variant_id` nullable, `filled`, `required`, `complete` | PK (`owner_id`, `locale`); index (`locale`, `complete`); FKs cascade |
| `hive_catalog_categories` | `id`, `parent_id` nullable, `path` `VARCHAR(255)`, `depth`, `position`, `external_id` | FK `parent_id` restrict; index `path` |
| `hive_catalog_category_translations` | `category_id`, `locale`, `name`, `slug` | PK (`category_id`, `locale`); FK cascade |
| `hive_catalog_product_categories` | `product_id`, `category_id`, `position` | PK (`product_id`, `category_id`); index (`category_id`, `position`); FKs cascade |
| `hive_catalog_stock` | `item_id` (the product without variants, or the variant), `product_id`, `variant_id` nullable, `on_hand` | PK `item_id`; FKs cascade |

- **Codes** are lowercase letters, digits and `_`, start with a letter, at most 60 characters, and never change.
- **`type`** is the key of a registered property type; the registry resolves it, the entity never branches on it.
- **`settings`** is validated by the property type on every write; it is configuration, never a value.
- **`mode`** is `AttributeMode` (`shared`, `per_variant`, `overridable`).
- **`axis_key`** is the variant's axis values in axis order, `colour=red;size=l`, so the database refuses two variants
  of one product with the same combination.
- **SKUs** are unique over products and variants through `hive_catalog_skus`, claimed by `Product` once a save has
  set every number, so the database refuses a duplicate; a number that moves to another variant keeps its row. A variant and a product without variants must have one; a product with
  variants may have one as its model number. The column is nullable because that rule depends on the product type.
- **The name** is the property `name` (type `text`, translatable), created by the migration in the tab `general`.
  Every product type has it, required and `shared`; it cannot be removed from a product type or deleted, and its kind
  and translatable setting cannot change.
- **At most three variant axes** per product type.
- **Category paths** are the ancestors' ids and the category's own, `/<id>/<id>/`, so a subtree is one
  `LIKE 'path%'` with a parameter, a move rewrites the subtree's paths in one update, and a category never moves under
  itself. Six levels fit the column; deeper is refused.

## Stock

A sellable item (a product without variants, or a variant) is counted in `hive_catalog_stock`
([ADR 057](../../adr/057-stock-in-the-catalogue-reservations-in-the-shop.md)). No row means it is not counted and
always available. Stock is no property and does not count towards completeness. Setting a count saves with the
product's flush; adding and taking units is one `UPDATE` that refuses to go below zero, so parallel sales never take
the last unit twice and parallel deliveries lose nothing. A copy starts uncounted; the trash keeps the counts and a
restore brings them back. Read, take and put back stock through `StockInterface` (`@api`); every change dispatches
`StockChangedEvent` and queues the product for the search index.

A change that waits is kept beside the product, in `hive_catalog_product_drafts`: per language, and only what differs. Products and variants themselves
have no draft or live stage and no versions ([ADR 053](../../adr/053-catalog-model-after-sulu-product-bundle.md)
§5): what is in their tables is what the website shows. Their URL is a Sulu route per locale.

## Values

One row per value, per locale, per part and per position. A row fills exactly one typed column, the one of its part's
storage kind; the others stay `NULL`.

| Column | Type | Note |
|--------|------|------|
| `id` | `BIGINT` auto increment | |
| `product_id` | `CHAR(36)` | always the product, also for a variant's value; FK cascade; one query loads a product with its variants |
| `variant_id` | nullable `CHAR(36)` | the variant, or `NULL` for the product's own value; FK cascade |
| `owner_id` | `CHAR(36)` | `variant_id` or else `product_id`, so the unique key has no `NULL` |
| `attribute_id` | `CHAR(36)` | FK restrict |
| `locale` | `VARCHAR(15)` | `''` for a value that is the same in every locale |
| `part` | `VARCHAR(30)` | `''` for a value of one part |
| `position` | `SMALLINT` | order of a multi-value, `0` otherwise |
| `string_value` | `VARCHAR(255)` | storage kind `string` |
| `text_value` | `TEXT` | `text`, rich text sanitized on save |
| `integer_value` | `BIGINT` | `integer`; decimals at the attribute's scale, measurements in the base unit |
| `boolean_value` | `BOOLEAN` | `boolean` |
| `date_value` | `DATE` | `date` |
| `datetime_value` | `DATETIME` | `datetime`, in UTC |
| `option_id` | nullable `CHAR(36)` | `option`; FK restrict, so a choice in use cannot be deleted |
| `reference_kind`, `reference_id` | `VARCHAR(30)`, `VARCHAR(36)` | `reference`: `product`, `variant`, `category`, `media`, `page` |
| `json_value` | `JSON` | `structured`; never filterable or sortable |

Keys: unique (`owner_id`, `attribute_id`, `locale`, `part`, `position`); indexes (`product_id`), (`attribute_id`,
`string_value`), (`attribute_id`, `integer_value`), (`attribute_id`, `option_id`), (`attribute_id`, `date_value`),
(`reference_kind`, `reference_id`).

- **No floats.** A decimal is an integer at the attribute's scale; a measurement an integer in its family's base unit.
- **Unique values** (`unique_values`) are checked per locale by the write service against saved values, and among
  the variants of the product being saved, as no database key spans the typed columns.
- **Queries** have literal text with values as parameters ([ADR 006](../../adr/006-security-model.md)); a list of
  products loads their values in one query, never one per product.

## Where a value lives

The mode of the property in the product's type decides it. A product type with variant axes has products with
variants; one without axes has products without variants.

| Mode | Product without variants | Product with variants | Variant |
|------|--------------------------|-----------------------|---------|
| `shared` | holds it | holds it | reads the product's |
| `per_variant` | holds it | never | holds it |
| `overridable` | holds it | holds the default | holds its own or reads the product's |

A write that puts a value where its mode does not allow it is refused. While products have values for a property, its
mode in their type, its kind, its translatable setting and the settings that give values their meaning (a scale, a
measurement family) cannot change, it cannot leave their type, and a choice that a product has cannot be removed.
What a product type's variants vary in cannot change while it has products. Only `overridable` inherits; `ProductResolver` does it
when it builds a `ProductView`.

A **variant axis** is a `per_variant`, not translatable property of a choice or yes/no type. Every variant has a value for every axis of
its product type, and its `axis_key` is rebuilt from them on each save.

## Completeness

Per locale, without fallback. A translatable required property counts in that locale; a non-translatable one in
`''`.

- A **variant** is complete in a locale when every required `per_variant` property has its own value and every
  required `overridable` property has its own or its product's.
- A **product without variants** is complete when every required property has a value.
- A **product with variants** is complete when every required `shared` and `overridable` property it holds has a
  value, and at least one enabled variant is complete.

Completeness is recorded per product and variant in every content locale on each save, and counted again through
the message `RefreshCompleteness` when a product type changes; route it to a worker for large catalogues. The website
lists enabled, complete products and, for a product with variants, its enabled, complete variants. The admin shows
"8 of 10" per product in the list's locale, filters on it and marks the missing fields in the form.

## Locale fallback

The website resolves a translatable value in the visitor's locale, and when missing, in its language (`de` for
`de_at`) and then the site's default locale. `ProductViewProviderInterface` (`@api`) gives a product or variant as a
`ProductView`: its values presented by their types, with that fallback. A non-translatable value is the same everywhere. The admin edits one locale and never shows a fallback value
as filled in.

## Deletion

| What | Allowed when | Otherwise |
|------|--------------|-----------|
| Property | It is not `name`, no product type uses it and no value exists | Refused, naming the product types and the number of products |
| Choice | No value chooses it | Refused, with the number of products (`option_id` restrict) |
| Tab | It holds no properties | Refused |
| Product type | It has no products | Refused, with the number of products |
| Product | Always | Goes to Sulu's trash with its variants, values, categories and route; restorable |
| Variant | Always | Removed after confirmation, with its values and SKU; the activity log records it |
| Category | It has no child categories and no products | Refused, saying which |

A property, choice, tab or product type is removed for good: it can only go while nothing uses it, so there is nothing
to restore. Products go to the trash. Every deletion and restore is an activity.
