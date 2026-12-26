# Catalog glossary

> **Who is this for:** developers and reviewers working on the `Catalog` context.
> **What you will know:** every catalogue term, its class, the word editors see in English and Dutch, and an example.

Code uses the class names. Editors only see the words in the *EN* and *NL* columns, never a code, a storage kind or
JSON. The terms follow Akeneo where one exists ([ADR 023](../../adr/023-one-package-with-catalog-and-shop.md) §3), so
a later import maps onto them. The model behind the terms is in [model.md](model.md).

## Setting up what products have

| Term | Class | EN | NL | What it is | Example |
|------|-------|----|----|------------|---------|
| Property | `Attribute` | Property | Eigenschap | One thing a product can have, with a type, labels per locale and type settings. Its code never changes. | *Colour*, code `colour`, type choice |
| Property type | `AttributeTypeInterface` | Kind of property | Soort eigenschap | What a property holds and how it is entered, stored, shown and searched. A host adds one in PHP. | *Text*, *Choice*, *Measurement* |
| Tab | `AttributeGroup` | Tab | Tabblad | Groups properties into one tab of the product form, in order. | *Specifications* |
| Choice | `AttributeOption` | Choice | Keuze | One value a choice property offers, with labels per locale and an order. | *Red*, code `red` |
| Product type | `ProductType` | Product type | Producttype | Which properties products of this type have, in which order, which are required, their mode and the variant axes. | *T-shirt*: name, description, colour, size, EAN |
| Mode | `AttributeMode` | Same for all variants / Per variant / Per variant, product gives the default | Gelijk voor alle varianten / Per variant / Per variant, product geeft de standaard | Where a property's value is set: on the product, on each variant, or on the product as a default a variant may change. Set per product type. | *Description* the same for all variants; *EAN* per variant |
| Variant axis | `VariantAxis` | Varies in | Varieert in | A per-variant choice or yes/no property that tells the variants of a product apart. At most three per product type. | *Colour* and *size* |
| Translatable | (setting on `Attribute`) | Different per language | Per taal anders | Whether a property has a value per locale or one value for all. | *Description* yes, *EAN* no |
| Required | (setting on the product type's property) | Required | Verplicht | The value must be filled in for the product to be complete. Per product type. | *Name* |
| Unique | (setting on `Attribute`) | No two products the same | Bij elk product anders | No two products or variants have the same value, per locale. | *EAN* |
| Filterable | (setting on `Attribute`) | Visitors can filter on it | Bezoekers kunnen erop filteren | The property is a filter on the website and a column filter in the admin list. | *Colour* |
| Shown | (setting on `Attribute`) | Visitors see it | Bezoekers zien het | Off for what only editors need. It is still searched. | *Supplier* |
| Fits | `FilterKind::Fit` | (the property's name) | (de naam van de eigenschap) | A *Linked products* property that says what a product fits. | *Fits*, *For printer* |
| Subject | `Subject` | (the product type's name) | (de naam van het producttype) | What other products fit: a product of its own, for sale or not. | *Volkswagen Golf VII 1.6 TDI* |
| Finder | `FinderView` | Choose: Car | Kies: Auto | Asks a visitor which subject they have, a question at a time. | Make, model, engine |
| Measurement family | `MeasurementFamilyInterface` | Kind of measurement | Soort maat | A group of units with one base unit; a host adds one in PHP. | *Weight*: g, kg, base unit mg |
| Value part | `ValuePart` | (never shown) | (never shown) | One stored part of a value that has more than one. | A range has `from` and `to` |

## Products

| Term | Class | EN | NL | What it is | Example |
|------|-------|----|----|------------|---------|
| Product | `Product` | Product | Product | Something in the catalogue, of one product type, with its own values. | *Classic T-shirt* |
| Name | (the property `name`) | Name | Naam | The one property every product type has: translatable, required, never removed. Lists, routes and the page title read it. | *Classic T-shirt* |
| Variant | `Variant` | Variant | Variant | One version of a product, told apart by its axis values, with its own per-variant values. | *Classic T-shirt, red, L* |
| SKU | (on `Product` and `Variant`) | Article number | Artikelnummer | The identifier the business uses for a sellable item: required on a variant and on a product without variants, optional on a product with variants (its model number). Unique over products and variants. | `TS-CL-RED-L` |
| Enabled | (on `Product` and `Variant`) | Active | Actief | Whether the item may show on the website. | |
| Value | `AttributeValue` | (the field itself) | (het veld zelf) | What a product or variant has for one property, in one locale or for all. | *Red* |
| Inherited value | (resolved by `ProductResolver`) | From the product | Van het product | A variant's value of an *Overridable* property that it does not set itself. | The product's *Material* on every variant without its own |
| External identifier | (on every catalogue entity) | External ID | Extern ID | The key of the item in another system, for a later import. Shown read-only under *Advanced*. | `akeneo:ts-classic` |
| Category | `Category` | Category | Categorie | A node in the catalogue's tree, with a name and a URL part per locale; a product is in any number of them, in order. | *Clothing > T-shirts* |
| Completeness | `Completeness` | Complete | Compleet | Whether all required values of a product or variant are filled in for a locale. | "Complete in Dutch: 8 of 10" |
| Locale fallback | (resolved by `ProductResolver`) | (never shown) | (never shown) | On the website, a translatable value missing in the visitor's locale is taken from the next locale of the webspace's chain. The admin and completeness never fall back. | English text on the German site until it is translated |
| Product view | `ProductView` | (website only) | (website only) | A product or variant resolved for one locale: values by mode and fallback, ready for Twig and search. | |
