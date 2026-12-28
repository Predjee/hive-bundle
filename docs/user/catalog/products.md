# Products and variants

> **Who is this for:** editors adding and filling in products.
> **What you will know:** how to add a product, fill in each language, and make and change its variants.

*Catalogue > Products* needs the permission *Catalogue products* (`yiggle.hive.catalog.products`). Products follow
their product type. You can make a product type while adding a product; for more properties or tabs, see
[Setting up the catalogue](setting-up.md).

![A product, with its page as visitors see it beside the form](../../images/product.jpg)

## Add a product

1. *Products > Add*: choose the product type (type a name that does not exist yet to create it as *New product
   type*, then tick what its variants differ in, such as *Size*, or nothing for a product without variants; a new
   type starts with a *Description* and *Pictures*, shown as the product's picture), fill in the name and, for a
   product without variants, the article number. **Save** in the bar under the form.
2. *Details* now shows the name, the numbers and the price, then the product's properties, grouped by tab, in the type's order. Fill them in and save in the
   same bar; *Undo changes* brings back what was saved.
   - Leave the article number of a product without variants empty and it gets one made from its name, such as `BLUE-MUG`. A product with variants may
     have a model number.
   - *Active* decides whether the product may be shown on the website.
   - *In stock* is how many units are left. Leave it empty when you do not count stock: the product can then always
     be ordered. A product with variants has this field on each variant instead.


## Before it goes live

```mermaid
stateDiagram-v2
    state "Live" as Live
    state "Changes not live" as Draft
    state "Waits for approval" as Wait
    [*] --> Live: Save and publish
    Live --> Draft: Save, not live yet
    Draft --> Live: publish
    Draft --> Live: throw the changes away
    Live --> Wait: somebody without the right to publish saves
    Wait --> Live: a colleague publishes
```

The third state is only there with `catalog.approval` on.

*Save and publish* changes the website at once. *Save, not live yet* keeps your changes aside, per language: the preview beside the form shows them, visitors do not. The
list names them under *Changes not live*. Open the product to publish them or throw them away. Only what you changed is kept, so stock that is sold meanwhile, or a price
somebody else changes, stays as it is.

Should somebody look first? Set `catalog.approval` to `true` and give the *Live* permission on products to the roles that may publish. Everybody else then saves for approval;
making variants, changing many products at once and importing need that permission too, as those change the website at once.

## More than one website

With more than one webspace in Sulu, a product has *Where it is shown*. On a website you leave out it is not in the lists, the search, the sitemap or the feed of that site, its
page does not open and it cannot be ordered. *Change products* does it for many at once. A new website starts with every product; fill the
[search index](search.md) again once you added one. Names, texts and prices are the same on every website; other prices for a group of customers are
[price agreements](../shop.md).

## See it as visitors will

Beside the product's page the admin shows the product as the website shows it, and follows what you type before you
save. Nothing is stored until **Save**. The preview also shows a product that is switched off or not complete yet.
Sulu's preview toolbar opens it in a window and shows it on a phone or tablet screen.

## Search engines

The section *Search engines* on the product's page holds, per language, the title and description search engines
show, the product's own URL part, and whether search engines may index it and find it in the sitemap. An empty
title or description uses the product's name and description; an empty URL part follows the name. Variants share
their product's texts. Import and export carry them as `seo_title@en`, `seo_description@nl` and so on. A duplicate
starts without them. A new URL part moves the page; its old address keeps redirecting to it.

## Add what is missing where you choose it

A field that chooses from the catalogue also adds what is missing. Type in **Categories** and choose *New category
"Summer"* to create it at the top level and put the product in it; type in a choice property such as *Colour* and
choose *Add "Mint"* to give the property that choice. Only what you may create is offered: a category needs the
categories permission, a choice or product type the catalogue setup permission. Move, rename or order what you added
later under *Categories* or *Setup*.

## Fill in another language

Switch the language at the top of the form. Properties that are *Different per language* take a value per language;
the others show the same value in every language. A language you have not filled in yet stays empty.

## Complete or not

A product is complete in a language when every required property has a value in that language; a product with
variants also needs one active, complete variant. In the list's language a product that misses something carries the
badge *Incomplete: 8 of 10*, and **Show > Incomplete** lists only those; the form marks each missing field. Only complete products will show on the
website in that language. A value missing in a language is never taken from another language for completeness.

## Find products

The list shows each product with its picture, name, article number, type and number of variants; a product that is
switched off or incomplete says so in a badge. Click a product, or move to it with the arrow keys and press Enter, to
open it; *Delete* is on the product.

- **Search** finds a product by its name in any language, its article number or that of a variant, and by the texts of
  every property when the search index is on.
- **Show** picks *All*, *Active*, *Switched off*, *Incomplete*, *Running low* or *Sold out*, each with how many products there are.
- A product whose stock is counted says *Sold out* when nothing is left, and *Low: 2 left* when no more are left of it,
  or of one of its variants, than its product type's *Running low at*. *Running low* lists all of those, sold out ones
  included: what to order again. A product with variants is sold out only when every variant is counted and
  none is left. What you sell with a delivery time says *On order* instead.
- **Filter** narrows the list by **product type**, **category** (a category also finds the products in its
  subcategories) and every property marked *Use as filter* that has choices, such as *Colour*. Pick several values of
  one filter to see products with any of them; several filters together show only products that match all of them.
  Each filter shows as a token under the search.
- The language at the top right is the language the names and completeness use. A product without a name in that language
  shows the name it has in another, and says that its name is missing.

## Change many products at once

Search, filter and pick the view until the list shows the products to change, then choose **Change products**: it
reaches every product the list shows, over all its pages. Pick what to change:

- **Set a value**: choose a property, then fill in its value as in the product form. A translated property is set
  in the list's language.
- **Empty a value**: the name cannot be emptied.
- **Activate or deactivate**.
- **Set stock**, **Add to stock** (a delivery) or **Take from stock**: a product with variants changes every variant.
  Taking more than a product or variant has, or adding to one whose stock is not counted, is refused for that
  product with the reason.
- **Put in the sale**, with a shop: a price or a percentage off, from when to when. See [Selling products](../shop.md#put-products-in-the-sale).
- **Categories**: add the products to categories or take them out; their other categories stay.

The screen says how many products the change reaches. It runs in the background; when it is done you see how many
changed and which did not, with the reason, for example a product whose type does not have the property.

## Duplicate a product or copy a language

**Duplicate** above the product makes a new product with every value and category of this one. Give it its own
article number; its variants, if you keep them, are numbered from it (`TS2-RED-L`). External IDs and values that
must be unique stay empty in the copy.

**Copy language** fills the language you are in from another one: the translated texts are copied into what is
still empty, or over everything when you tick *Also replace texts that are filled in*. Variants are included.

## Deleted by mistake

A deleted product goes to Sulu's **Trash** with its variants, values in every language and categories. Restore it
there and it comes back as it was, with the same address, so pages that show it find it again; categories that were
deleted meanwhile are left out. A deleted category goes to the trash as well.

Each product and category has an **Activity** tab: who created, changed, deleted or restored it, and when. Changes
to product types, properties and tabs are in Sulu's activity log too. A change to many products at once, or an
import, is not listed per product.

## On your pages

- In the text editor, **Link** offers *Products*: link a word to a product's page.
- A **Teaser** can show a product: its name, its description for search engines, its picture and a link.
- The **sitemap** for search engines lists every product and category page the website shows.
- A media item's or page's **References** lists the products that use it, and Sulu warns before you delete it.

Only products the website shows (active and complete in the language) are linked or teased.

## Spreadsheets

Export the list to a spreadsheet, change it and import it again: see [Import and export](import-export.md).

## Variants

A product of a type that varies (for example in size) has a *Variants* section on its page, below its details.

To make many at once, tick the values per property in that section (for example four colours and five sizes); a
value that is missing, such as a new size *XXL*, is added with the field under it. The section shows the first
article numbers it will give, such as `TS-RED-L`, built from the product's model number and the chosen values; fill
in the model number and save before making them to start with yours. To build them otherwise, change *Article
numbers*: `{sku}` is the model number, `{axes}` the chosen values, or name one such as `{colour}`. The section says
how many new variants this makes; combinations that exist are skipped, so making them again is safe. Save other
changes first: making variants reloads the page.

The variants are listed as a table: their values, article number, stock (empty: not counted) and whether they are
active, changed right in the table and saved with the page. For the rest, open **Details per variant**:

1. **Add a variant by hand** for a single combination: choose its values for the properties the variants vary in,
   its article number, and whether it is active.
2. Fill in what is set per variant, such as an EAN.
3. A property that is *Per variant, product gives the default* shows empty on a variant until you give that variant
   its own value. Empty means the product's value; clear the field to go back to it.
4. Removing a variant there and saving deletes it; to switch several off, use *Change products* or the import.

Two variants of one product cannot have the same combination of values, and no two products or variants share an
article number. Values of a property that is *No two products the same* are refused when another product already
has them.

## Products from another system

When your organisation keeps products in another system, such as a PIM, a developer can connect it. What that system fills
in is grey on the product's page and says where it comes from; change it there. The rest, such as stock, prices and texts for
search engines, you type in here.

A product that system no longer has is switched off, not deleted. Its page says so under *Active*. Switch it on to go on
selling it yourself.
