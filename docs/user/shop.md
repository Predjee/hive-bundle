# Selling products

> **Who is this for:** editors who sell what is in the catalogue, and the developer who switches the shop on.
> **What you will know:** how a product gets a price, what visitors see, and how the cart behaves.

The shop sells the products of the [catalogue](catalog/products.md). A developer switches it on with
`yiggle_hive.shop.enabled`; it needs `catalog.enabled` and `commerce.enabled`, see [Configuration](configuration.md).

## Give a product a price

1. Open the product under *Catalogue > Products* and fill in *Price*. A product with a price is for sale; without one
   visitors see it but cannot order it.
2. A variant that costs something else gets its own price in the variants' table. *As product* means it costs what the
   product costs.
3. *VAT rate* and *What is it?* only need an answer when the product is not a normal good at the standard rate.

Prices are with VAT, unless the [shop settings](shop-settings.md) say that you sell to businesses only. Change many
prices at once with *Change products* or the [import file](catalog/import-export.md).

When you lower a price, visitors see the lowest price of the 30 days before beside the new one. The shop works it out;
you type only the new price.

## What the visitor sees

- **On a product's page**: the price, a quantity and *Add to cart*. With variants, the visitor chooses one first.
- **In the cart**: a line per product with its price today. A changed price is said, and so is a product with fewer
  units left than the visitor wants. What is sold out or no longer for sale stays visible until the visitor removes it
  and does not count in the total.
- **In your site's header**: a link to the cart with the number of products, once your developer adds
  `{{ hive_cart_link() }}` to the site's template.

A cart reserves nothing: units are set aside when the order is placed. The cart is kept in the visitor's browser with a
cookie, set when the first product is added, for 30 days after the last change (`shop.cart_days`).

A cart holds at most 50 different products, and 999 units of each.
