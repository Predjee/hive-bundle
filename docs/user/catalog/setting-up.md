# Setting up the catalogue

> **Who is this for:** administrators who want to shape what products have, or tidy it up.
> **What you will know:** how to make tabs, properties and product types, and what each choice means.

Switch the catalogue on with `yiggle_hive.catalog.enabled: true` (see [Configuration](../configuration.md)).

Not sure how to put your products in? Start with the [examples](examples.md).

You rarely need this page to start: adding a product creates its product type when you type a new one, and a new
category or a new choice of a property is added straight from the product. Come here to give a type its properties,
to set what its variants differ in, to rename, to order or to remove.

Everything below is under *Catalogue > Setup* and needs the permission *Catalogue setup* (`yiggle.hive.catalog.setup`).
*Setup* has a tab each for product types, properties and property tabs: a list whose rows open
the item, and **Add** in the toolbar. A property shows *Per language* and
*Filterable* when it is. Labels are kept per language: switch the language at the top right to fill in another one.

How the words belong together:

```mermaid
flowchart LR
    Tab["Tab<br/>Specifications"] --> Prop["Property<br/>Colour, Weight"]
    Prop --> Choice["Choices<br/>Red, Blue"]
    Type["Product type<br/>T-shirt"] -->|has| Prop
    Type -->|"variants differ in"| Axis["Colour, Size"]
    Type --> Product["Product<br/>Harbour tee"]
    Product --> Variant["Variant<br/>Red, L"]
```

You set up the first four once. After that everybody only adds products.

## 1. Tabs

A tab is a tab of the product form. *General* always exists and cannot be removed. Add a tab such as
*Specifications* and give it a position; lower numbers come first. A tab that still holds properties cannot be
removed.

## 2. Properties

A property is one thing a product can have, such as *Colour* or *Weight*.

1. Give it a name and choose its kind. The kinds are text, long text, formatted text, whole number, number with
   decimals, from – to, measurement, yes or no, date, one choice, several choices, web address, images and files,
   linked products and linked page.
2. Choose its tab and fill in the settings the kind offers, such as the highest number or the unit of a measurement.
3. For *One choice* and *Several choices*, add the choices and drag them in order.
4. Switch on what applies:
   - **Different per language**: a value per language, such as a description. Off for an EAN or a weight.
   - **No two products the same**: refuses a value another product already has, such as an EAN.
   - **Visitors see it**: on by default. Off for what only you need, such as a supplier or a note. A visitor who searches for it still finds
     the product, so a hidden list of numbers or synonyms helps the search.
   - **Visitors can filter on it**: a filter on the website and in the product list. For a number, **How visitors
     filter it** offers *From and to* (two boxes) or *Slider* (a slider between the lowest and highest value of the
     products shown, with the boxes beneath it, which also work without JavaScript). For *Linked products* it asks
     visitors which car, printer or other thing they have and shows what fits it; first choose *Only products of these types*. See
     [Parts that fit a car](examples.md#parts-that-fit-a-car).

The code under *Advanced* is made from the name and never changes. *Name* is part of every product type and keeps
its kind. A property that a product type uses cannot be removed; take it out of the product types first.

## 3. Product types

A product type says which properties its products have, such as *T-shirt*.

1. Give it a name. *Name* is always the first property.
2. Add properties in the order of the product form. Per property choose:
   - **Required**: the product is not complete without it.
   - **Variants**: *Same for all variants* (a description), *Per variant* (an EAN or the size), or *Per variant,
     product gives the default* (a material most variants share).
3. Under **Varies in**, choose up to three properties the variants differ in, such as colour and size. Only *One
   choice* and *Yes or no* properties set per variant can be chosen. A product type without them has products
   without variants.

4. Under **On the product page**, choose which property is the product's **picture** (an *Images and files*
   property) and which is its **description** (a *Formatted text* or *Long text* property), shown as text above the
   details. A new type starts with the catalogue's own *Description* and *Pictures* in these places; choose your own
   properties instead, or take them out of the type if its products need neither. Neither is listed again among the
   product's details, and neither are the values a variant is chosen by. Properties of the kind *Linked products* show
   below the details, as products with their picture. With the shop on, one of them can be **offered in the cart**, see
   [Offer what goes with it](../shop.md#offer-what-goes-with-it). Search engine texts are on each product, see
   [Products and variants](products.md#search-engines).
5. Under **Stock**, **Running low at** puts products and variants of this type with that many units or fewer left under
   *Running low* in the product list. With the shop on, the order that reaches the number also sends a mail to *Email
   address for invoices* in the business settings. Leave it empty for neither.

Saved changes apply at once. A refused change says what to do instead, in the admin's language.
