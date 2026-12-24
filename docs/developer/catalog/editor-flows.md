# Catalog editor flows

> **Who is this for:** developers building the catalogue admin, and reviewers checking a screen against its task.
> **What you will know:** the tasks editors do in the catalogue, in order, with the screens each one touches.

Screens follow [ADR 056](../../adr/056-the-admin-follows-the-task-not-the-model.md) (the interface follows the task,
the code carries the model; lists open records; a field creates what is missing) and the admin rules of the bundle: plain words, no codes as labels, no JSON, every choice a dropdown where possible.
Settings forms are built in PHP ([ADR 016](../../adr/016-settings-sections-in-php.md)); the product form is generated
per product type. Every write goes as a message over `sulu_message_bus` and is validated on the server.

## Navigation

| Menu | Screen | Permission (security context) | Who |
|------|--------|-------------------------------|-----|
| *Catalogue > Products* | Product list, product form | `yiggle.hive.catalog.products` | editors |
| *Catalogue > Categories* | Category tree | `yiggle.hive.catalog.categories` | editors |
| *Catalogue > Setup* | Tabs *Product types*, *Properties*, *Property tabs* | `yiggle.hive.catalog.setup` | administrators |

## 0. The reference task

*Sell a T-shirt in three sizes (S, M, L) in a new category "Summer".* It takes the product's pages and nothing else:

1. *Products > Add*: type *T-shirt* in *Product type* and choose *New product type "T-shirt"* if it does not exist;
   tick *Size* under *Its variants differ in*, fill in the name. Save.
2. On the product: type *Summer* in *Categories* and choose *New category "Summer"*.
3. In *Variants*: tick *S*, *M*, *L* (or add a missing size there), *Make 3 variants*. Save.

*Setup* is not opened. Walked through on hive-sandbox at YH-1166d (EN).

## 1. Set up a product type

*An administrator prepares what T-shirts have, once.*

1. *Settings > Catalogue > Property tabs*: add *General* and *Specifications*, drag them in order.
2. *Properties > Add*: a label (*Colour*), a kind of property picked by its editor word (*One choice*), the tab, and
   the kind's own settings; for a choice, the choices with drag order. *Different per language*, *Visitors can filter
   on it* and *No two products the same* are switches with one line of help. The code is made from the label and shown
   once, read-only, under *Advanced*, with the external ID.
3. *Product types > Add*: a label (*T-shirt*); *Name* is already in it and cannot be removed. Then *Add property* opens a picker grouped per tab. Per property in the
   type: *Required*, and the mode as three plain options. *Varies in* lists the per-variant choice and yes/no
   properties to choose up to three axes from.
4. Saving shows what the type means in one sentence: "T-shirts vary in colour and size; 3 properties are set per
   variant."

Refusals say what to do: a property in use cannot change kind ("Used by 120 products; make a new property instead").

## 2. Add a product

*An editor adds the Classic T-shirt.*

1. *Products > Add* asks the product type first (skipped when there is one).
2. The form has one tab per property tab of the type, one field per property, in order; required fields are marked.
   *Name* comes first. A product type with axes shows a *Variants* section and an optional *Model number*; without axes,
   the product has a required *Article number*.
3. Save. The header shows completeness per locale: "Complete in English: 8 of 10".

## 3. Fill a language

*A translator adds the Dutch texts.*

1. The locale switcher in the toolbar changes to *Dutch*. Only translatable properties are editable; the others show
   their value with "Same in every language".
2. *Products* in Dutch with *Show > Incomplete* lists the work; each row's badge says how much is missing.

## 4. Make variants

*The editor creates the sizes and colours.*

1. In the product's *Variants* section: per axis, tick the values (*Red*, *Blue*; *S*, *M*, *L*), or add a missing one
   (*XXL*). The section says "6 new" and skips combinations that exist; *Make 6 variants* makes them.
2. The variant list below shows one block per combination: axis values, article number (required), active.
3. Opening a variant shows its per-variant fields to fill in; *Same for all variants* fields are read-only with
   "Set on the product"; *Per variant, product gives the default* fields show the product's value with "From the
   product" until changed, and *Use the product's value* undoes a change.

## 5. Find incomplete products

*Before a launch, the editor checks what is missing.*

1. *Products* shows *All*, *Active*, *Switched off* and *Incomplete* with their counts, and filters on *Product type*,
   *Category* (with its subcategories) and each filterable property with choices.
2. An incomplete product's badge shows the score in the list's locale; the chosen product lists the other locales that
   miss something.
3. The product form marks each missing required field.

## 6. Organise categories

*The editor builds the shop's navigation.*

1. *Catalogue > Categories* is a tree: add, rename per locale (with its URL part), drag to move.
2. A product's *Categories* field on its form chooses categories from the tree; the category's own screen orders
   its products by drag.

## 7. Show products on a page

*The editor puts products on a landing page.*

1. On a Sulu page, the *Products* content type picks products by hand (a variant is linked as its product page with
   `?variant=<id>`); the smart content *Products*
   picks them by category, product type or property filters.
2. A product's own page is its Sulu route, shown when it is active and complete in that locale. Content around a
   product, such as a campaign, is a Sulu page that shows it; the product itself has no draft or live stage.
