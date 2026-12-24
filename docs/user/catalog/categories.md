# Categories

> **Who is this for:** editors organising the catalogue for the website.
> **What you will know:** how to build the category tree, order its products and put a product in categories.

*Catalogue > Categories* needs the permission *Catalogue categories* (`yiggle.hive.catalog.categories`).

## The tree

The list shows every category, each a step in under its parent, with how many subcategories it has; **Search**
finds a category by name and then shows its whole path. Choose one to see where it sits, with **Edit**, **Add
below**, **Move** and **Delete** beside the list.

- **Add** in the toolbar adds a category at the top; **Add below** adds one under the chosen category. Give it a name per language; its URL part is made
  from the name, and you can change it.
- **Move** asks where the chosen category goes, with everything below it: the top level or another category. Its own
  branch is not offered, and the tree goes at most six levels deep.
- **Position** orders categories among their siblings; equal positions follow the name.
- **Delete** a category once it has no subcategories and no products: move or remove those first.

## Products in a category

- On a category, *Products* lists its products in the order the website shows them; drag to change it, add or remove
  products there.
- On a product, *Categories* chooses the categories it is in. A product new to a category comes last.

Change a URL part only before pages or other sites link to the category: the old address does not redirect.

## On the website

In a Sulu site, each active product that is complete in a language has a page at `/products/<its name>`, and each
category at `/categories/<its URL parts>`, in that language. A product that is inactive or incomplete there is not
found. On pages, the property type *Products* (`hive_catalog_product_selection`) chooses products by hand, and smart
content *Products* lists them from a category, with or without its subcategories, of chosen product types. Saving a
product or category clears its cached pages.
