# Categories

> **Who is this for:** editors organising the catalogue for the website.
> **What you will know:** how to build the category tree, order its products and put a product in categories.

*Catalogue > Categories* needs the permission *Catalogue categories* (`yiggle.hive.catalog.categories`).

## The tree

The list shows every category, each a step in under its parent, with how many subcategories it has; **Search**
finds a category by name and then shows its whole path. Click a category to open it.

- **Add** in the list's toolbar adds a category at the top; **Add below** on a category adds one under it. Give it a name per language; its URL part is made
  from the name, and you can change it.
- **Move** on a category asks where it goes, with everything below it: the top level or another category. Its own
  branch is not offered, and the tree goes at most six levels deep.
- **Position** orders categories among their siblings; equal positions follow the name.
- **Filters on this page** chooses which filters the category's page offers: properties visitors can filter on and
  *Only what is available*, in the catalogue's order. Left empty, the page offers every filter its products have.
  The preview beside the form shows the choice at once. How a number filters (boxes or a slider) is set on the
  property.
- **Delete** a category once it has no subcategories and no products: move or remove those first.


## Search engines

The section *Search engines* holds, per language, the title and description search engines show and whether they
may index the category and find it in the sitemap. An empty title uses the category's name; the URL part is the field
*URL part* above.

## See it as visitors will

Beside a saved category the admin shows its page as the website does and follows its name as you type; nothing is
stored until **Save**.

## Products in a category

- On a category, *Products* lists its products in the order the website shows them; drag to change it, add or remove
  products there.
- On a product, *Categories* chooses the categories it is in. A product new to a category comes last.

A new URL part moves the category's page, and those of its subcategories; their old addresses keep redirecting.

## On the website

In a Sulu site, each active product that is complete in a language has a page at `/products/<its name>`, and each
category at `/categories/<its URL parts>`, in that language. A product that is inactive or incomplete there is not
found. On pages, the property type *Products* (`hive_catalog_product_selection`) chooses products by hand, and smart
content *Products* lists them from a category, with or without its subcategories, of chosen product types. Saving a
product or category clears its cached pages.
